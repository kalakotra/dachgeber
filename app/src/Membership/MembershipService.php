<?php

declare(strict_types=1);

namespace App\Membership;

use App\Billing\Due;
use App\Billing\DueService;
use App\Billing\FeeSchedule;
use App\Billing\MandateService;
use App\Mail\MembershipMailer;
use LogicException;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\DB;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Member;

/** The life of a membership: application, approval, changes, leaving. */
class MembershipService
{
    use Injectable;

    /** Unconfirmed applications are deleted after this many days. */
    public const CONFIRM_DAYS = 14;

    /**
     * Stores an application; it counts only after the address is confirmed.
     *
     * @param array<string,mixed> $values cleaned by HostInput
     * @param list<array{FirstName:string,Surname:string}> $persons
     * @return array{0:Host,1:string} the entry and the secret for the confirmation link
     */
    public function apply(array $values, array $persons, string $consentText): array
    {
        $token = bin2hex(random_bytes(24));
        $host = Host::create();
        DB::get_conn()->withTransaction(function () use ($host, $values, $persons, $consentText, $token): void {
            $this->assign($host, $values);
            $host->Status = HostStatus::Unconfirmed->value;
            $host->ShowInPortal = true;
            $host->ConsentAt = DBDatetime::now()->getValue();
            $host->ConsentText = $consentText;
            $host->ConfirmTokenHash = hash('sha256', $token);
            if (($values['PaymentMethod'] ?? '') === Host::SEPA && !$host->HostOnly) {
                MandateService::create()->sign($host, (string) $values['Iban'], (string) $values['AccountHolder'], (string) ($values['Bic'] ?? ''));
            }
            $host->write();
            $this->replacePersons($host, $persons);
        });

        return [$host, $token];
    }

    public function findByToken(int $id, string $token): ?Host
    {
        $host = Host::get()->byID($id);

        return $host !== null && $host->ConfirmTokenHash && hash_equals((string) $host->ConfirmTokenHash, hash('sha256', $token)) ? $host : null;
    }

    public function confirm(Host $host): void
    {
        if ($host->getStatusEnum() !== HostStatus::Unconfirmed) {
            return;
        }
        $host->Status = HostStatus::Pending->value;
        $host->write();
        MembershipMailer::create()->newApplication($host);
    }

    public function approve(Host $host): void
    {
        if (!in_array($host->getStatusEnum(), [HostStatus::Pending, HostStatus::Unconfirmed], true)) {
            throw new LogicException('Dieses Mitglied ist schon freigegeben.');
        }
        DB::get_conn()->withTransaction(function () use ($host): void {
            MemberAccounts::create()->ensure($host);
            $fees = FeeSchedule::current();
            $host->Number = (int) $host->Number ?: Host::nextNumber();
            $host->Status = HostStatus::Active->value;
            $host->ConfirmTokenHash = null;
            if (!$host->HostOnly) {
                $host->AccessFrom = $host->StartsNow ? Host::today() : ($fees->currentYear + 1) . '-01-01';
            }
            $host->write();
            DueService::create()->charge($host, $fees->firstPayment((bool) $host->HostOnly, (bool) $host->IsAdfc, (bool) $host->StartsNow));
        });
        MembershipMailer::create()->welcome($host);
    }

    public function reject(Host $host): void
    {
        if (!in_array($host->getStatusEnum(), [HostStatus::Pending, HostStatus::Unconfirmed], true)) {
            throw new LogicException('Nur neue Anmeldungen lassen sich ablehnen.');
        }
        MembershipMailer::create()->rejected($host);
        $host->delete();
    }

    public function suspend(Host $host, bool $suspend): void
    {
        $expected = $suspend ? HostStatus::Active : HostStatus::Suspended;
        if ($host->getStatusEnum() !== $expected) {
            throw new LogicException($suspend ? 'Nur aktive Mitglieder lassen sich sperren.' : 'Dieses Mitglied ist nicht gesperrt.');
        }
        $host->Status = ($suspend ? HostStatus::Suspended : HostStatus::Active)->value;
        $host->write();
    }

    /**
     * Records what differs from the stored entry.
     *
     * @param array<string,mixed> $values cleaned by HostInput; Features and Persons as lists
     */
    public function requestChange(Host $host, array $values, string $message = ''): ?ChangeRequest
    {
        $changed = [];
        foreach ($values as $name => $value) {
            if ($name === 'IbanEncrypted' || $value !== HostInput::current($host, $name)) {
                $changed[$name] = $value;
            }
        }
        if ($changed === [] && $message === '') {
            return null;
        }
        // Only the latest version waits: the form always holds the whole entry.
        $change = $host->Changes()->filter('Status', ChangeRequest::OPEN)->first() ?? ChangeRequest::create();
        $change->HostID = $host->ID;
        $change->Payload = json_encode($changed, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $change->Message = $message;
        $change->write();
        MembershipMailer::create()->changeReceived($change);

        return $change;
    }

    public function applyChange(ChangeRequest $change): void
    {
        $this->assertOpen($change);
        $host = Host::get()->byID($change->HostID) ?? throw new LogicException('Das Mitglied gibt es nicht mehr.');
        DB::get_conn()->withTransaction(function () use ($change, $host): void {
            $values = $change->getValues();
            $moved = array_intersect_key($values, array_flip(['Street', 'PostalCode', 'City', 'Country'])) !== [];
            if ($moved && !isset($values['Latitude'])) {
                // The old point would be wrong; the geocoding task sets a new one.
                $values['Latitude'] = $values['Longitude'] = 0;
            }
            $this->assign($host, $values);
            if (isset($values['IbanEncrypted'])) {
                MandateService::create()->sign($host, \App\Support\Cipher::decrypt((string) $values['IbanEncrypted']), (string) ($values['AccountHolder'] ?? $host->AccountHolder), (string) ($values['Bic'] ?? ''));
            } elseif (($values['PaymentMethod'] ?? '') === Host::TRANSFER) {
                MandateService::create()->revoke($host);
            }
            if (isset($values['HostOnly']) && !$values['HostOnly'] && !$host->AccessFrom) {
                // From host only to active member: pays like everyone else from the coming year on.
                $fees = FeeSchedule::current();
                $host->AccessFrom = ($fees->currentYear + 1) . '-01-01';
                DueService::create()->charge($host, $fees->firstPayment(false, (bool) $host->IsAdfc, false));
            }
            if (isset($values['EmailPrivate'])) {
                MemberAccounts::create()->assertFree((string) $values['EmailPrivate'], $host);
            }
            $host->write();
            MemberAccounts::create()->sync($host);
            if (isset($values['Persons'])) {
                $this->replacePersons($host, $values['Persons']);
            }
            $this->close($change, ChangeRequest::APPLIED);
        });
        MembershipMailer::create()->changeDecided($change);
    }

    public function rejectChange(ChangeRequest $change): void
    {
        $this->assertOpen($change);
        $this->close($change, ChangeRequest::REJECTED);
        MembershipMailer::create()->changeDecided($change);
    }

    public function resign(Resignation $resignation, string $leavesOn): Host
    {
        $host = $resignation->HostID ? Host::get()->byID($resignation->HostID) : null;
        if ($resignation->Status !== Resignation::OPEN) {
            throw new LogicException('Dieser Austritt ist schon erledigt.');
        }
        if ($host === null || $host->getStatusEnum() === HostStatus::Left) {
            throw new LogicException('Bitte ordnen Sie den Austritt zuerst einem Mitglied zu und speichern Sie.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $leavesOn)) {
            throw new LogicException('Bitte geben Sie an, zu welchem Tag der Austritt gilt.');
        }
        $host->LeavesOn = $leavesOn;
        $host->write();
        $resignation->Status = Resignation::DONE;
        $resignation->write();
        MembershipMailer::create()->resignationConfirmed($host);
        if ($leavesOn <= Host::today()) {
            $this->leave($host);
        }

        return $host;
    }

    /**
     * Ends the membership: closes the account and deletes everything not needed for the accounts
     * (name, address, member number and dues stay).
     */
    public function leave(Host $host): void
    {
        DB::get_conn()->withTransaction(function () use ($host): void {
            if ($host->MemberID) {
                Member::get()->byID($host->MemberID)?->delete();
            }
            if (!$host->Dues()->filter('Status', Due::COLLECTING)->exists()) {
                MandateService::create()->revoke($host);
            }
            foreach ($host->Persons() as $person) {
                $person->delete();
            }
            foreach ($host->Changes() as $change) {
                $change->delete();
            }
            foreach (['EmailPublic', 'Phone', 'Mobile', 'Features', 'Notes', 'AdfcNumber', 'Salutation'] as $field) {
                $host->$field = '';
            }
            $host->EmailPrivate = '';
            $host->Latitude = $host->Longitude = 0;
            $host->PlacesHouse = $host->PlacesGarden = 0;
            $host->ShowInPortal = false;
            $host->MemberID = 0;
            $host->Status = HostStatus::Left->value;
            $host->LeavesOn = $host->LeavesOn ?: Host::today();
            $host->write();
        });
    }

    /** @return array{left:int,expired:int} */
    public function daily(): array
    {
        $left = 0;
        $leaving = Host::get()->filter(['Status' => [HostStatus::Active->value, HostStatus::Suspended->value], 'LeavesOn:LessThanOrEqual' => Host::today()]);
        foreach ($leaving->toArray() as $host) {
            $this->leave($host);
            $left++;
        }
        // Account data kept for a running debit goes once the debit is settled.
        foreach (Host::get()->filter(['Status' => HostStatus::Left->value, 'IbanEncrypted:not' => [null, '']])->toArray() as $host) {
            if (!$host->Dues()->filter('Status', Due::COLLECTING)->exists()) {
                MandateService::create()->revoke($host);
                $host->write();
            }
        }
        $expired = 0;
        $limit = date('Y-m-d H:i:s', DBDatetime::now()->getTimestamp() - self::CONFIRM_DAYS * 86400);
        foreach (Host::get()->filter(['Status' => HostStatus::Unconfirmed->value, 'Created:LessThan' => $limit])->toArray() as $host) {
            $host->delete();
            $expired++;
        }

        return ['left' => $left, 'expired' => $expired];
    }

    /** @param list<array{FirstName:string,Surname:string}> $persons */
    public function replacePersons(Host $host, array $persons): void
    {
        foreach ($host->Persons()->toArray() as $person) {
            $person->delete();
        }
        foreach ($persons as $index => $person) {
            HouseholdPerson::create(['HostID' => $host->ID, 'FirstName' => $person['FirstName'], 'Surname' => $person['Surname'], 'Sort' => $index + 1])->write();
        }
    }

    /** @param array<string,mixed> $values */
    private function assign(Host $host, array $values): void
    {
        foreach ($values as $name => $value) {
            match (true) {
                $name === 'Features' => $host->Features = HostFeature::encode((array) $value),
                in_array($name, ['Persons', 'Iban', 'IbanEncrypted', 'AccountHolder', 'Bic', 'PaymentMethod'], true) => null,
                $name === 'Latitude' || $name === 'Longitude' => $host->$name = $value === '' ? 0 : $value,
                default => $host->$name = $value,
            };
        }
    }

    private function assertOpen(ChangeRequest $change): void
    {
        if ($change->Status !== ChangeRequest::OPEN) {
            throw new LogicException('Diese Rückmeldung ist schon bearbeitet.');
        }
    }

    /** Bank data does not stay in finished requests. */
    private function close(ChangeRequest $change, string $status): void
    {
        $values = $change->getValues();
        if (isset($values['IbanEncrypted'])) {
            $values['IbanEncrypted'] = '';
        }
        $change->Payload = json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $change->Status = $status;
        $change->write();
    }
}
