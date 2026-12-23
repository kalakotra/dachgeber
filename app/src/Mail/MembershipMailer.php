<?php

declare(strict_types=1);

namespace App\Mail;

use App\Billing\Due;
use App\Billing\SepaRun;
use App\Membership\ChangeRequest;
use App\Membership\Host;
use App\Membership\MemberAccounts;
use App\Membership\Resignation;
use App\Support\Money;
use App\Support\SiteTemplate;
use Psr\Log\LoggerInterface;
use SilverStripe\Control\Director;
use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Security\Security;
use SilverStripe\SiteConfig\SiteConfig;
use Throwable;

/** All mails of the membership. Sending never breaks the action that caused it: errors are logged and returned as false. */
class MembershipMailer
{
    use Injectable;

    public function confirmAddress(Host $host, string $link): bool
    {
        return $this->send($host->EmailPrivate, 'Bitte bestätigen Sie Ihre E-Mail-Adresse', 'ConfirmAddress', $host, ['Link' => $link]);
    }

    public function newApplication(Host $host): bool
    {
        return $this->toOperator('Neue Anmeldung: ' . $host->getFullName() . ', ' . $host->City, 'OperatorNotice', [
            'Text' => sprintf('%s aus %s %s hat sich angemeldet und die E-Mail-Adresse bestätigt.', $host->getFullName(), $host->PostalCode, $host->City),
        ]);
    }

    public function welcome(Host $host): bool
    {
        $lines = ArrayList::create();
        $total = 0;
        foreach ($host->Dues()->filter('Status', Due::OPEN)->sort('Year') as $due) {
            $total += (int) $due->AmountCents;
            $lines->push(ArrayData::create(['Label' => $due->getLabel(), 'Amount' => $due->getAmount()]));
        }

        return $this->send($host->EmailPrivate, 'Willkommen beim DACHGEBER', 'Welcome', $host, [
            'PasswordLink' => $this->passwordLink($host),
            'Lines' => $lines,
            'Total' => Money::format($total),
            'HasAccessNow' => $host->hasDirectoryAccess(),
            'AccessFrom' => $host->AccessFrom ? $host->dbObject('AccessFrom')->Format('dd.MM.y') : '',
        ]);
    }

    public function rejected(Host $host): bool
    {
        return $this->send($host->EmailPrivate, 'Ihre Anmeldung beim DACHGEBER', 'Rejected', $host);
    }

    /** First login of an existing member, and „Zugang anfordern“. */
    public function access(Host $host): bool
    {
        return $this->send($host->EmailPrivate ?: $host->EmailPublic, 'Ihr Zugang zum DACHGEBER', 'Access', $host, ['PasswordLink' => $this->passwordLink($host)]);
    }

    public function changeReceived(ChangeRequest $change): bool
    {
        $host = $change->Host();

        return $this->toOperator('Rückmeldung von ' . $host->getTitle(), 'OperatorNotice', [
            'Text' => sprintf('%s hat Angaben geändert: %s.', $host->getTitle(), $change->getChangedLabels()),
        ]);
    }

    public function changeDecided(ChangeRequest $change): bool
    {
        $applied = $change->Status === ChangeRequest::APPLIED;

        return $this->send($change->Host()->EmailPrivate, $applied ? 'Ihre Änderungen sind übernommen' : 'Ihre Änderungen beim DACHGEBER', 'ChangeDecided', $change->Host(), [
            'Applied' => $applied,
            'Fields' => $change->getChangedLabels(),
        ]);
    }

    public function resignationReceived(Resignation $resignation): bool
    {
        $this->toOperator('Austritt: ' . $resignation->Name, 'OperatorNotice', [
            'Text' => sprintf('%s (DG-Nummer %d) möchte austreten.', $resignation->Name, $resignation->Number),
        ]);

        return $this->send($resignation->Email, 'Wir haben Ihren Austritt erhalten', 'ResignationReceived', null, [
            'Name' => $resignation->Name,
            'Number' => $resignation->Number,
            'ReceivedAt' => $resignation->dbObject('Created')->Format("dd.MM.y 'um' HH:mm 'Uhr'"),
        ]);
    }

    public function resignationConfirmed(Host $host): bool
    {
        return $this->send($host->EmailPrivate ?: $host->EmailPublic, 'Ihr Austritt ist bestätigt', 'ResignationConfirmed', $host, [
            'LeavesOn' => $host->dbObject('LeavesOn')->Format('dd.MM.y'),
        ]);
    }

    public function sendQueued(QueuedMail $mail): bool
    {
        $host = $mail->Host();
        if (!$host->isInDB() || !$host->isCurrent()) {
            return true;
        }

        return match ($mail->Kind) {
            QueuedMail::INVITE => $this->access($host),
            QueuedMail::EDITION => $this->send($host->EmailPrivate, 'Die neue DACHGEBER-Ausgabe ist da', 'NewEdition', $host),
            QueuedMail::DEBIT_NOTICE => $this->debitNotice($host, SepaRun::get()->byID($mail->RefID)),
            default => true,
        };
    }

    private function debitNotice(Host $host, ?SepaRun $run): bool
    {
        if ($run === null) {
            return true;
        }
        $cents = (int) $run->Dues()->filter('HostID', $host->ID)->sum('AmountCents');

        return $this->send($host->EmailPrivate, 'Ankündigung: Lastschrift am ' . $run->dbObject('CollectOn')->Format('dd.MM.y'), 'DebitNotice', $host, [
            'Amount' => Money::format($cents),
            'CollectOn' => $run->dbObject('CollectOn')->Format('dd.MM.y'),
            'Iban' => $host->IbanMasked,
            'Mandate' => $host->MandateReference,
            'CreditorId' => SiteConfig::current_site_config()->SepaCreditorId,
        ]);
    }

    private function passwordLink(Host $host): string
    {
        $member = MemberAccounts::create()->ensure($host);

        return Director::absoluteURL(Security::getPasswordResetLink($member, $member->generateAutologinTokenAndStoreHash()));
    }

    /** @param array<string,mixed> $data */
    private function toOperator(string $subject, string $template, array $data): bool
    {
        $config = SiteConfig::current_site_config();

        return $this->send((string) ($config->OperatorEmail ?: $config->ContactEmail), $subject, $template, null, $data + ['AdminLink' => Director::absoluteURL('admin/dachgeber')]);
    }

    /** @param array<string,mixed> $data */
    private function send(?string $to, string $subject, string $template, ?Host $host, array $data = []): bool
    {
        try {
            if (!filter_var((string) $to, FILTER_VALIDATE_EMAIL)) {
                return false;
            }
            $config = SiteConfig::current_site_config();
            $html = SiteTemplate::render('App/Email/' . $template, $data + ['Host' => $host, 'Config' => $config, 'PortalLink' => Director::absoluteURL('mitglieder')]);
            $email = Email::create()
                ->setFrom((string) Email::config()->get('admin_email'), 'DACHGEBER')
                ->setTo((string) $to)
                ->setSubject($subject)
                ->html($html)
                ->text(Convert::html2raw($html));
            if (filter_var((string) $config->ContactEmail, FILTER_VALIDATE_EMAIL)) {
                $email->setReplyTo((string) $config->ContactEmail);
            }
            $email->send();

            return true;
        } catch (Throwable $e) {
            Injector::inst()->get(LoggerInterface::class)->error('Mail „' . $template . '“ nicht gesendet: ' . $e->getMessage(), ['exception' => $e]);

            return false;
        }
    }
}
