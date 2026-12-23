<?php

declare(strict_types=1);

namespace App\Billing;

use App\Mail\QueuedMail;
use App\Membership\Host;
use App\Membership\HostStatus;
use App\Support\Cipher;
use App\Support\Iban;
use DateTimeImmutable;
use Digitick\Sepa\PaymentInformation;
use Digitick\Sepa\TransferFile\Factory\TransferFileFacadeFactory;
use LogicException;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\DB;
use SilverStripe\SiteConfig\SiteConfig;

/** Collects open dues with a mandate into one pain.008 file (one debit per member). */
class SepaExporter
{
    use Configurable;
    use Injectable;

    /** Format German banks accept since the end of 2025. */
    private static string $pain_format = 'pain.008.001.08';

    public function build(SepaRun $run): void
    {
        if (!$run->isInDB() || !$run->isDraft()) {
            throw new LogicException('Die Datei zu diesem Lauf gibt es schon.');
        }
        if (!FeeSchedule::sepaAvailable()) {
            throw new LogicException('Bitte tragen Sie zuerst Gläubiger-ID und IBAN ein (Einstellungen > Zahlung) und setzen Sie DATA_ENCRYPTION_KEY.');
        }
        $config = SiteConfig::current_site_config();

        DB::get_conn()->withTransaction(function () use ($run, $config): void {
            /** @var array<int,array{host:Host,dues:list<Due>}> $byHost */
            $byHost = [];
            foreach (Due::get()->filter('Status', Due::OPEN)->sort(['HostID' => 'ASC', 'Year' => 'ASC', 'ID' => 'ASC']) as $due) {
                $byHost[(int) $due->HostID]['dues'][] = $due;
            }
            foreach (array_chunk(array_keys($byHost), 500) as $ids) {
                foreach (Host::get()->filter(['ID' => $ids, 'Status' => HostStatus::Active->value]) as $host) {
                    $byHost[(int) $host->ID]['host'] = $host;
                }
            }
            $byHost = array_filter($byHost, static fn (array $row): bool => isset($row['host']) && $row['host']->hasMandate());
            if ($byHost === []) {
                throw new LogicException('Es gibt keine offenen Beiträge mit gültigem Lastschriftmandat.');
            }

            $id = 'DG' . $run->ID . '-' . date('YmdHis');
            $holder = (string) ($config->BankHolder ?: $config->Title);
            $file = TransferFileFacadeFactory::createDirectDebit($id, $holder, (string) static::config()->get('pain_format'));
            $total = 0;
            // Sorted before anything is written: using a mandate turns „first“ into „recurring“.
            $groups = [PaymentInformation::S_FIRST => [], PaymentInformation::S_RECURRING => []];
            foreach ($byHost as $row) {
                $groups[$row['host']->MandateUsed ? PaymentInformation::S_RECURRING : PaymentInformation::S_FIRST][] = $row;
            }
            foreach ($groups as $sequence => $rows) {
                if ($rows === []) {
                    continue;
                }
                $payment = [
                    'id' => $id . '-' . ($sequence === PaymentInformation::S_FIRST ? 'F' : 'R'),
                    'dueDate' => new DateTimeImmutable((string) $run->CollectOn),
                    'creditorName' => $holder,
                    'creditorAccountIBAN' => Iban::normalise((string) $config->BankIban),
                    'seqType' => $sequence,
                    'creditorId' => preg_replace('/\s+/', '', (string) $config->SepaCreditorId),
                    'localInstrumentCode' => 'CORE',
                ];
                if ($config->BankBic) {
                    $payment['creditorAgentBIC'] = strtoupper((string) $config->BankBic);
                }
                $file->addPaymentInfo($sequence, $payment);
                foreach ($rows as ['host' => $host, 'dues' => $dues]) {
                    $cents = array_sum(array_map(static fn (Due $d): int => (int) $d->AmountCents, $dues));
                    $total += $cents;
                    $transfer = [
                        'amount' => $cents,
                        'debtorIban' => $host->getIban(),
                        'debtorName' => (string) ($host->AccountHolder ?: $host->getFullName()),
                        'debtorMandate' => (string) $host->MandateReference,
                        'debtorMandateSignDate' => new DateTimeImmutable((string) $host->MandateSignedOn),
                        'remittanceInformation' => 'DACHGEBER ' . implode(', ', array_map(static fn (Due $d): string => $d->getLabel(), $dues)) . ', DG-Nr. ' . $host->Number,
                        'endToEndId' => 'DG' . $run->ID . '-' . $host->Number,
                    ];
                    if ($host->Bic) {
                        $transfer['debtorBic'] = (string) $host->Bic;
                    }
                    $file->addTransfer($sequence, $transfer);
                    foreach ($dues as $due) {
                        $due->Status = Due::COLLECTING;
                        $due->SepaRunID = $run->ID;
                        $due->write();
                    }
                    if (!$host->MandateUsed) {
                        $host->MandateUsed = true;
                        $host->write();
                    }
                    QueuedMail::push(QueuedMail::DEBIT_NOTICE, $host, (int) $run->ID);
                }
            }
            $run->FileEncrypted = Cipher::encrypt($file->asXML());
            $run->Transfers = count($byHost);
            $run->TotalCents = $total;
            $run->write();
        });
    }

    public function xml(SepaRun $run): string
    {
        return Cipher::decrypt((string) $run->FileEncrypted);
    }

    /** After the bank has booked: everything not returned counts as paid. */
    public function markBooked(SepaRun $run): int
    {
        if ($run->isDraft() || $run->BookedOn) {
            throw new LogicException($run->BookedOn ? 'Der Lauf ist schon als gebucht vermerkt.' : 'Bitte erstellen Sie zuerst die Lastschriftdatei.');
        }
        $count = 0;
        DB::get_conn()->withTransaction(function () use ($run, &$count): void {
            foreach ($run->Dues()->filter('Status', Due::COLLECTING) as $due) {
                DueService::create()->markPaid($due);
                $count++;
            }
            $run->BookedOn = Host::today();
            $run->write();
        });

        return $count;
    }
}
