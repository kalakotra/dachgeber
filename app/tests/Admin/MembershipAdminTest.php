<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Billing\Due;
use App\Billing\MandateService;
use App\Billing\SepaRun;
use App\Directory\Edition;
use App\Directory\Geocoder;
use App\Import\ImportRun;
use App\Membership\Host;
use App\Membership\MembershipService;
use App\Membership\Resignation;
use App\Tests\AppFunctionalTest;
use App\Tests\FakeGeocoder;
use App\Tests\Support;
use SilverStripe\Assets\File;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\SecurityToken;

/** Opens every form and presses every button once, the way the CMS does it. */
class MembershipAdminTest extends AppFunctionalTest
{
    protected $usesDatabase = true;

    protected function setUp(): void
    {
        parent::setUp();
        DBDatetime::set_mock_now('2026-12-23 12:00:00');
        Support::config();
        Injector::inst()->registerService(new FakeGeocoder(), Geocoder::class);
        $this->logInWithPermission('ADMIN');
    }

    private function itemUrl(string $tab, DataObject $record): string
    {
        return "admin/dachgeber/$tab/EditForm/field/$tab/item/" . ($record->ID ?: 'new');
    }

    /** @param array<string,mixed> $data */
    private function press(string $tab, DataObject $record, string $action, array $data = []): string
    {
        $url = $this->itemUrl($tab, $record);
        $form = $this->get($url . '/edit');
        $this->assertSame(200, $form->getStatusCode(), "$tab form");
        $this->assertStringContainsString('action_' . $action, $form->getBody(), "$tab button $action");
        $response = $this->post($url . '/ItemEditForm', $data + ["action_$action" => '1', 'SecurityID' => SecurityToken::inst()->getValue()]);
        $this->assertSame(200, $response->getStatusCode(), "$tab $action: " . strip_tags((string) $response->getBody()));

        return html_entity_decode(strip_tags((string) $response->getBody()));
    }

    public function testListsAndNewForms(): void
    {
        foreach (['neu', 'mitglieder', 'rueckmeldungen', 'austritte', 'beitraege', 'lastschriften', 'ausgaben', 'import'] as $tab) {
            $this->assertSame(200, $this->get("admin/dachgeber/$tab")->getStatusCode(), $tab);
        }
        foreach (['mitglieder' => Host::class, 'lastschriften' => SepaRun::class, 'ausgaben' => Edition::class, 'import' => ImportRun::class] as $tab => $class) {
            $this->assertSame(200, $this->get($this->itemUrl($tab, $class::create()))->getStatusCode(), "new $tab");
        }
    }

    public function testHostActions(): void
    {
        $host = Support::host(['Number' => 0, 'Status' => 'pending', 'StartsNow' => true, 'Latitude' => 0, 'Longitude' => 0, 'AccessFrom' => null]);
        $this->assertStringContainsString('Punkt gesetzt', $this->press('neu', $host, 'doLocate'));
        // Approved entries move to the tab „Mitglieder“; the message has to come along.
        $this->assertStringContainsString('Freigegeben. DG-Nummer 1', $this->press('neu', $host, 'doApprove'));
        $this->assertStringContainsString('/item/' . $host->ID . '/edit', (string) $this->mainSession->lastUrl());
        $this->assertSame('active', Host::get()->byID($host->ID)->Status);
        $this->assertEmailSent($host->EmailPrivate, null, 'Willkommen beim DACHGEBER');
        $this->assertStringContainsString('Passworts ist unterwegs', $this->press('mitglieder', $host, 'doInvite'));
        $this->press('mitglieder', $host, 'doSuspend');
        $this->assertSame('suspended', Host::get()->byID($host->ID)->Status);
        $this->press('mitglieder', $host, 'doUnsuspend');
        $this->assertSame('active', Host::get()->byID($host->ID)->Status);

        $other = Support::host(['Number' => 0, 'Status' => 'pending']);
        $this->press('neu', $other, 'doReject');
        $this->assertNull(Host::get()->byID($other->ID));
    }

    public function testSavingAHostInTheCms(): void
    {
        $host = Support::host();
        $url = $this->itemUrl('mitglieder', $host);
        $this->get($url . '/edit');
        $save = ['FirstName' => 'Erika', 'Surname' => 'Geändert', 'Country' => 'DE', 'FeatureSelection' => ['dusche' => 'dusche', 'keller' => 'keller'], 'PaymentMethod' => 'transfer', 'AccountHolder' => 'E. G.',
            'EmailPrivate' => $host->EmailPrivate, 'Latitude' => '53,08', 'Longitude' => '8.8', 'PlacesHouse' => '1', 'PlacesGarden' => '0', 'ShowInPortal' => '1', 'action_doSave' => '1', 'SecurityID' => SecurityToken::inst()->getValue()];
        $this->post($url . '/ItemEditForm', $save + ['NewIban' => Support::IBAN]);
        $saved = Host::get()->byID($host->ID);
        $this->assertSame('Geändert', $saved->Surname);
        $this->assertSame(['dusche', 'keller'], $saved->getFeatureCodes());
        $this->assertEqualsWithDelta(53.08, (float) $saved->Latitude, 0.000001);
        $this->assertTrue($saved->hasMandate(), 'A new IBAN switches to direct debit');
        $this->assertSame(Support::IBAN, $saved->getIban());

        $this->post($url . '/ItemEditForm', ['Surname' => 'Falsch'] + $save + ['NewIban' => 'DE00']);
        $body = $this->get($url . '/edit')->getBody();
        $this->assertStringContainsString('IBAN ist nicht gültig', html_entity_decode($body));
        $this->assertSame('Geändert', Host::get()->byID($host->ID)->Surname);
    }

    public function testRequestsAndResignation(): void
    {
        $host = Support::host();
        $change = MembershipService::create()->requestChange($host, ['Phone' => '030 1']);
        $this->press('rueckmeldungen', $change, 'doApplyChange');
        $this->assertSame('030 1', Host::get()->byID($host->ID)->Phone);
        $change = MembershipService::create()->requestChange(Host::get()->byID($host->ID), ['Phone' => '030 2']);
        $this->press('rueckmeldungen', $change, 'doRejectChange');
        $this->assertSame('030 1', Host::get()->byID($host->ID)->Phone);

        $resignation = Resignation::create(['Number' => $host->Number, 'Name' => 'x', 'Email' => 'x@example.org']);
        $resignation->write();
        $this->assertStringContainsString('zum 30.06.2027 bestätigt', $this->press('austritte', $resignation, 'doResign', ['HostID' => $host->ID, 'OpLeavesOn' => '2027-06-30']));
        $this->assertSame('2027-06-30', Host::get()->byID($host->ID)->LeavesOn);
    }

    public function testDuesAndDebit(): void
    {
        $host = Support::host();
        MandateService::create()->sign($host, Support::IBAN, 'E. B.');
        $host->write();
        foreach ([2027, 2028, 2029] as $year) {
            Due::create(['HostID' => $host->ID, 'Year' => $year, 'AmountCents' => 1800])->write();
        }
        $dues = Due::get()->sort('Year')->toArray();
        $this->press('beitraege', $dues[0], 'doPaid');
        $this->press('beitraege', $dues[1], 'doWaive');
        $run = SepaRun::create(['CollectOn' => '2027-01-20']);
        $run->write();
        $this->assertStringContainsString('1 Lastschriften', $this->press('lastschriften', $run, 'doBuildDebit'));
        $xml = $this->get($this->itemUrl('lastschriften', $run) . '/xml');
        $this->assertSame(200, $xml->getStatusCode());
        $this->assertStringContainsString(Support::IBAN, $xml->getBody());
        $this->press('lastschriften', $run, 'doBooked');
        $this->press('beitraege', $dues[2], 'doReturned');
        $this->assertSame(['paid', 'cancelled', 'returned'], Due::get()->sort('Year')->column('Status'));
    }

    public function testEditionAndImport(): void
    {
        Support::host();
        $edition = Edition::create(['Title' => '2027-1']);
        $edition->write();
        $this->assertStringContainsString('Ausgabe mit 1 Einträgen', $this->press('ausgaben', $edition, 'doBuildEdition'));
        $this->assertStringContainsString('1 E-Mails', $this->press('ausgaben', $edition, 'doAnnounce'));

        $file = File::create();
        $file->setFromString("DG-Nr;Name;PLZ;Ort\n77;Kim Test;28199;Bremen\n", 'Import/mitglieder.csv');
        $file->write();
        $run = ImportRun::create(['CsvFileID' => $file->ID, 'ShowInPortal' => true]);
        $run->write();
        $this->assertStringContainsString('gespeichert ist noch nichts', $this->press('import', $run, 'doCheckImport'));
        $this->assertFalse(Host::get()->filter('Number', 77)->exists());
        $this->assertStringContainsString('1 neue', $this->press('import', $run, 'doImport'));
        $this->assertTrue(Host::get()->filter('Number', 77)->exists());
        $this->assertNull(File::get()->byID($file->ID), 'The CSV with the addresses must not stay on the server');
    }

    public function testNotForMembers(): void
    {
        $this->logOut();
        $this->logInAs(\App\Membership\MemberAccounts::create()->ensure(Support::host()));
        $this->assertNotSame(200, $this->get('admin/dachgeber/mitglieder')->getStatusCode());
        $this->assertFalse(Host::singleton()->canView());
    }
}
