<?php

declare(strict_types=1);

namespace App\Tests\Membership;

use App\Billing\Due;
use App\Billing\DueService;
use App\Billing\FeeSchedule;
use App\Billing\MandateService;
use App\Billing\SepaExporter;
use App\Billing\SepaRun;
use App\Mail\QueuedMail;
use App\Membership\ChangeRequest;
use App\Membership\Host;
use App\Membership\MemberAccounts;
use App\Membership\MembershipService;
use App\Membership\Resignation;
use App\Support\Cipher;
use App\Tests\Support;
use LogicException;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Member;

class MembershipServiceTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected function setUp(): void
    {
        parent::setUp();
        DBDatetime::set_mock_now('2026-12-23 12:00:00');
        Support::config();
    }

    public function testFirstPaymentMatchesPublishedAmounts(): void
    {
        $fees = FeeSchedule::current();
        $sum = static fn (array $lines): int => array_sum(array_column($lines, 'cents'));
        $this->assertSame(3900, $sum($fees->firstPayment(false, false, true)));
        $this->assertSame(2700, $sum($fees->firstPayment(false, true, true)));
        $this->assertSame(2100, $sum($fees->firstPayment(false, false, false)));
        $this->assertSame([], $fees->firstPayment(true, false, true));
    }

    public function testApproveGivesNumberAccountDuesAndAccess(): void
    {
        Support::host(['Number' => 4711]);
        $now = Support::host(['Number' => 0, 'Status' => 'pending', 'StartsNow' => true, 'AccessFrom' => null]);
        $later = Support::host(['Number' => 0, 'Status' => 'pending', 'StartsNow' => false, 'AccessFrom' => null]);
        $only = Support::host(['Number' => 0, 'Status' => 'pending', 'HostOnly' => true, 'AccessFrom' => null]);
        foreach ([$now, $later, $only] as $host) {
            MembershipService::create()->approve($host);
        }
        $this->assertSame([4712, 4713, 4714], [(int) $now->Number, (int) $later->Number, (int) $only->Number]);
        $this->assertTrue($now->hasDirectoryAccess());
        $this->assertFalse($later->hasDirectoryAccess());
        $this->assertSame('2028-01-01', $later->AccessFrom);
        $this->assertFalse($only->hasDirectoryAccess());
        $this->assertSame(0, $only->Dues()->count());
        $this->assertSame(3900, (int) $now->Dues()->sum('AmountCents'));
        $this->assertNotNull(Member::get()->byID($now->MemberID));
        $this->assertEmailSent($now->EmailPrivate, null, 'Willkommen beim DACHGEBER', '/39\x{00A0}€/u');
        $this->expectException(LogicException::class);
        MembershipService::create()->approve($now);
    }

    public function testAccountIsNeverSharedOrTakenOver(): void
    {
        $admin = Member::create(['Email' => 'chef@example.org']);
        $admin->write();
        $host = Support::host(['Status' => 'pending', 'EmailPrivate' => 'chef@example.org']);
        try {
            MembershipService::create()->approve($host);
            $this->fail('Expected refusal');
        } catch (LogicException) {
            $this->assertSame('pending', Host::get()->byID($host->ID)->Status);
        }
        $this->assertNull(MemberAccounts::hostOf($admin));
    }

    public function testChangeOnlyAppliesAfterApproval(): void
    {
        $host = Support::host();
        MemberAccounts::create()->ensure($host);
        $change = MembershipService::create()->requestChange($host, [
            'Phone' => '030 999', 'Surname' => $host->Surname, 'Street' => 'Neue Str. 9', 'EmailPrivate' => 'neu@example.org', 'PlacesHouse' => 1,
            'Persons' => [['FirstName' => 'Kim', 'Surname' => 'Beispiel']], 'Features' => ['dusche'], 'PaymentMethod' => Host::SEPA, 'AccountHolder' => 'E. Beispiel', 'IbanEncrypted' => Cipher::encrypt(Support::IBAN),
        ]);
        $this->assertSame(['Phone', 'Street', 'EmailPrivate', 'Persons', 'Features', 'PaymentMethod', 'AccountHolder', 'IbanEncrypted'], array_keys($change->getValues()));
        $this->assertStringNotContainsString('3704', (string) $change->Payload);
        $this->assertNotSame('030 999', Host::get()->byID($host->ID)->Phone);

        MembershipService::create()->applyChange($change);
        $host = Host::get()->byID($host->ID);
        $this->assertSame('030 999', $host->Phone);
        $this->assertFalse($host->hasLocation(), 'Point of the old address must go');
        $this->assertSame('neu@example.org', $host->Member()->Email);
        $this->assertSame('Kim Beispiel', $host->Persons()->first()->getTitle());
        $this->assertTrue($host->hasMandate());
        $this->assertSame(Support::IBAN, $host->getIban());
        $this->assertSame('', ChangeRequest::get()->byID($change->ID)->getValues()['IbanEncrypted']);
    }

    public function testUnchangedFormCreatesNoRequest(): void
    {
        $host = Support::host(['Features' => '|dusche|']);
        $host = Host::get()->byID($host->ID);
        $this->assertNull(MembershipService::create()->requestChange($host, ['Phone' => $host->Phone, 'Features' => ['dusche'], 'PlacesHouse' => 1, 'IsAdfc' => false, 'Latitude' => 53.07, 'Persons' => []]));
    }

    public function testLeavingRemovesPersonalData(): void
    {
        $host = Support::host(['Notes' => 'Klingel links']);
        MemberAccounts::create()->ensure($host);
        MandateService::create()->sign($host, Support::IBAN, 'E. B.');
        $host->write();
        $memberId = $host->MemberID;
        $resignation = Resignation::create(['Number' => $host->Number, 'Name' => $host->getFullName(), 'Email' => 'x@example.org', 'HostID' => $host->ID]);
        $resignation->write();
        MembershipService::create()->resign($resignation, '2027-01-15');
        $this->assertTrue(Host::get()->byID($host->ID)->isCurrent());

        DBDatetime::set_mock_now('2027-01-15 03:00:00');
        $this->assertFalse(Host::listed()->filter('ID', $host->ID)->exists());
        $this->assertSame(['left' => 1, 'expired' => 0], MembershipService::create()->daily());
        $host = Host::get()->byID($host->ID);
        $this->assertSame('left', $host->Status);
        $this->assertNull(Member::get()->byID($memberId));
        foreach (['Phone', 'EmailPrivate', 'Notes', 'IbanEncrypted'] as $field) {
            $this->assertEmpty($host->$field, $field);
        }
        $this->assertNotEmpty($host->Surname);
    }

    public function testUnconfirmedApplicationsExpire(): void
    {
        [$host] = MembershipService::create()->apply(['FirstName' => 'A', 'Surname' => 'B', 'EmailPrivate' => 'a@example.org'], [], 'x');
        DBDatetime::set_mock_now('2027-01-10 03:00:00');
        $this->assertSame(1, MembershipService::create()->daily()['expired']);
        $this->assertNull(Host::get()->byID($host->ID));
    }

    public function testChargeYearIsRepeatableAndSkipsTheRightPeople(): void
    {
        $full = Support::host(['IsAdfc' => true]);
        Support::host(['HostOnly' => true]);
        Support::host(['Status' => 'suspended']);
        Support::host(['LeavesOn' => '2027-12-31']);
        Support::host(['AccessFrom' => '2029-01-01']);
        $this->assertSame(1, DueService::create()->chargeYear(2028));
        $this->assertSame(0, DueService::create()->chargeYear(2028));
        $this->assertSame(1200, (int) $full->Dues()->first()->AmountCents);
    }

    public function testDirectDebitFile(): void
    {
        $dues = DueService::create();
        $new = Support::host();
        $old = Support::host();
        $transfer = Support::host();
        MandateService::create()->sign($new, Support::IBAN, 'Erika Beispiel');
        MandateService::create()->sign($old, Support::IBAN_2, 'Max Beispiel', '', 'ALT-77', '2015-03-01', true);
        $new->write();
        $old->write();
        foreach ([$new, $old, $transfer] as $host) {
            $dues->charge($host, FeeSchedule::current()->firstPayment(false, false, false));
        }
        $run = SepaRun::create(['CollectOn' => '2027-01-15']);
        $run->write();
        SepaExporter::create()->build($run);

        $this->assertSame([2, 4200], [(int) $run->Transfers, (int) $run->TotalCents]);
        $this->assertStringNotContainsString(Support::IBAN, (string) $run->FileEncrypted);
        $xml = new \SimpleXMLElement(SepaExporter::create()->xml($run));
        $xml->registerXPathNamespace('p', 'urn:iso:std:iso:20022:tech:xsd:pain.008.001.08');
        $text = static fn (string $path): array => array_map('strval', $xml->xpath($path));
        $this->assertSame(['42.00'], $text('//p:GrpHdr/p:CtrlSum'));
        $this->assertSame(['FRST', 'RCUR'], $text('//p:SeqTp'));
        $this->assertSame(['21.00', '21.00'], $text('//p:InstdAmt'));
        $this->assertContains('ALT-77', $text('//p:MndtId'));
        $this->assertSame(['2027-01-15', '2027-01-15'], $text('//p:ReqdColltnDt'));
        $this->assertSame(2, QueuedMail::get()->filter('Kind', QueuedMail::DEBIT_NOTICE)->count());
        $this->assertSame(2, $transfer->Dues()->filter('Status', Due::OPEN)->count());

        $this->assertSame(4, SepaExporter::create()->markBooked($run));
        $due = $new->Dues()->first();
        $dues->markReturned($due);
        $this->assertSame(Due::RETURNED, $due->Status);
        $second = SepaRun::create(['CollectOn' => '2027-02-15']);
        $second->write();
        $this->expectException(LogicException::class);
        SepaExporter::create()->build($second);
    }

    public function testDebitNeedsCreditorIdAndNotice(): void
    {
        $this->assertTrue(FeeSchedule::sepaAvailable());
        Support::config(false);
        $this->assertFalse(FeeSchedule::sepaAvailable());
        $this->assertFalse(SepaRun::create(['CollectOn' => '2026-12-30'])->validate()->isValid());
        $this->assertTrue(SepaRun::create(['CollectOn' => '2027-01-06'])->validate()->isValid());
    }
}
