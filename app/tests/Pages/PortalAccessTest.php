<?php

declare(strict_types=1);

namespace App\Tests\Pages;

use App\Directory\Edition;
use App\Directory\EditionBuilder;
use App\Directory\Geocoder;
use App\Membership\ChangeRequest;
use App\Membership\Host;
use App\Membership\MemberAccounts;
use App\Membership\Resignation;
use App\Pages\AccessPage;
use App\Pages\PortalPage;
use App\Pages\RegistrationPage;
use App\Pages\ResignationPage;
use App\Pages\PortalPageController;
use App\Tests\AppFunctionalTest;
use App\Tests\FakeGeocoder;
use App\Tests\Support;
use Psr\SimpleCache\CacheInterface;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\SecurityToken;
use SilverStripe\Versioned\Versioned;

class PortalAccessTest extends AppFunctionalTest
{
    protected $usesDatabase = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->autoFollowRedirection = false;
        DBDatetime::set_mock_now('2026-12-23 12:00:00');
        Support::config();
        // The limits live in a cache that outlasts a test.
        Injector::inst()->get(CacheInterface::class . '.RateLimiter')->clear();
        Injector::inst()->registerService(new FakeGeocoder(), Geocoder::class);
        foreach (['mitglieder' => PortalPage::class, 'anmeldung' => RegistrationPage::class, 'rueckmeldung' => AccessPage::class, 'austritt' => ResignationPage::class] as $segment => $class) {
            $page = $class::create(['Title' => $segment, 'URLSegment' => $segment]);
            $page->write();
            $page->publishSingle();
        }
    }

    private function loginHost(Host $host): void
    {
        $this->logInAs(MemberAccounts::create()->ensure($host));
    }

    /** Shows the form, lets time pass and sends it. */
    private function send(string $url, array $data): HTTPResponse
    {
        $this->get($url);
        DBDatetime::set_mock_now(date('Y-m-d H:i:s', DBDatetime::now()->getTimestamp() + 20));

        return $this->post($url, $data + ['SecurityID' => SecurityToken::inst()->getValue(), 'Website' => '']);
    }

    public function testGuestsGetNothing(): void
    {
        $secret = Support::host(['Surname' => 'Geheim']);
        foreach (['', '/daten', '/ort/' . $secret->ID, '/eintrag', '/downloads', '/datei/pdf', '/ausweis', '/beitrag', '?eintrag=' . $secret->ID] as $path) {
            $response = $this->get('mitglieder' . $path);
            $this->assertSame(302, $response->getStatusCode(), $path);
            $this->assertStringContainsString('Security/login', (string) $response->getHeader('Location'));
            $this->assertStringNotContainsString('Geheim', (string) $response->getBody());
        }
    }

    public function testWhoSeesAddresses(): void
    {
        $secret = Support::host(['Surname' => 'Geheim', 'Phone' => '0421 7777']);
        $cases = [
            'active' => [[], 200],
            'host only' => [['HostOnly' => true], 403],
            'not yet' => [['AccessFrom' => '2027-01-01'], 403],
            'suspended' => [['Status' => 'suspended'], 403],
            'left' => [['LeavesOn' => '2026-12-20'], 403],
        ];
        foreach ($cases as $name => [$data, $code]) {
            $this->loginHost(Support::host($data));
            foreach (['/daten', '/ort/' . $secret->ID] as $path) {
                $this->assertSame($code, $this->get('mitglieder' . $path)->getStatusCode(), "$name $path");
            }
            $page = $this->get('mitglieder?eintrag=' . $secret->ID);
            $this->assertSame(200, $page->getStatusCode(), $name);
            $code === 200
                ? $this->assertStringContainsString('Geheim', $page->getBody(), $name)
                : $this->assertStringNotContainsString('Geheim', $page->getBody(), $name);
            if ($code === 403) {
                $this->assertSame(403, $this->get('mitglieder/datei/pdf')->getStatusCode(), $name);
                $this->assertSame(403, $this->get('mitglieder/ausweis')->getStatusCode(), $name);
            }
        }
    }

    public function testMapDataHasNoNames(): void
    {
        Support::host(['Surname' => 'Geheim', 'Phone' => '0421 7777']);
        $hidden = Support::host(['ShowInPortal' => false]);
        $this->loginHost(Support::host());
        $body = $this->get('mitglieder/daten')->getBody();
        $this->assertCount(2, json_decode($body, true)['points']);
        $this->assertStringNotContainsString('Geheim', $body);
        $this->assertStringNotContainsString('7777', $body);
        $this->assertSame(404, $this->get('mitglieder/ort/' . $hidden->ID)->getStatusCode());
        $this->assertSame(404, $this->get('mitglieder/datei/pdf')->getStatusCode());
    }

    public function testOpeningEntriesIsLimited(): void
    {
        PortalPageController::config()->set('details_per_hour', 3);
        $host = Support::host();
        $this->loginHost(Support::host());
        $codes = [];
        for ($i = 0; $i < 4; $i++) {
            $codes[] = $this->get('mitglieder/ort/' . $host->ID)->getStatusCode();
        }
        $this->assertSame([200, 200, 200, 429], $codes);
        $this->assertSame(429, $this->get('mitglieder?eintrag=' . $host->ID)->getStatusCode());
    }

    public function testContentIsEscaped(): void
    {
        $host = Support::host(['Notes' => '<script>alert(1)</script>', 'Surname' => '"><img src=x>']);
        $this->loginHost(Support::host());
        $body = $this->get('mitglieder/ort/' . $host->ID)->getBody();
        $this->assertStringNotContainsString('<script>', $body);
        $this->assertStringNotContainsString('<img', $body);
        $search = $this->get('mitglieder?ort=' . rawurlencode('"><script>x</script>'))->getBody();
        $this->assertStringNotContainsString('<script>x', $search);
    }

    public function testEditionDownloadOnTheLiveSite(): void
    {
        $edition = Edition::create(['Title' => '2027-1']);
        $edition->write();
        EditionBuilder::create()->build($edition);
        $member = Support::host();
        $only = Support::host(['HostOnly' => true]);
        Versioned::set_stage(Versioned::LIVE);
        $this->loginHost($member);
        foreach (['pdf' => '%PDF', 'gpx' => '<?xml', 'kmz' => 'PK'] as $type => $start) {
            $response = $this->get('mitglieder/datei/' . $type . '?stage=Live');
            $this->assertSame(200, $response->getStatusCode(), $type);
            $this->assertStringStartsWith($start, $response->getBody());
        }
        $this->assertSame(404, $this->get('mitglieder/datei/exe')->getStatusCode());
        $this->loginHost($only);
        $this->assertSame(403, $this->get('mitglieder/datei/pdf')->getStatusCode());
    }

    public function testMemberCardIsAPdf(): void
    {
        $this->loginHost(Support::host());
        $response = $this->get('mitglieder/ausweis');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('%PDF', $response->getBody());
    }

    private function application(array $more = []): array
    {
        return $more + [
            'HostOnly' => '0', 'IsAdfc' => '0', 'StartsNow' => '1', 'FirstName' => 'Nora', 'Surname' => 'Neu', 'Street' => 'Weg 1', 'PostalCode' => '28199', 'City' => 'Bremen', 'Country' => 'DE',
            'EmailPrivate' => 'Nora@Example.org', 'Phone' => '0421 123456', 'PlacesHouse' => '2', 'PlacesGarden' => '', 'Features' => ['dusche', 'boese'], 'PaymentMethod' => 'sepa',
            'AccountHolder' => 'Nora Neu', 'Iban' => Support::IBAN, 'Mandate' => '1', 'ConsentRules' => '1', 'ConsentData' => '1', 'Persons' => [['FirstName' => 'Kim', 'Surname' => 'Neu'], ['FirstName' => '', 'Surname' => '']],
        ];
    }

    public function testApplicationWithConfirmation(): void
    {
        $response = $this->send('anmeldung', $this->application());
        $this->assertSame(302, $response->getStatusCode(), strip_tags((string) $response->getBody()));
        $host = Host::get()->filter('EmailPrivate', 'nora@example.org')->first();
        $this->assertSame('unconfirmed', $host->Status);
        $this->assertSame(['dusche'], $host->getFeatureCodes());
        $this->assertSame(1, $host->Persons()->count());
        $this->assertSame(Support::IBAN, $host->getIban());
        $this->assertStringContainsString('willige ein', $host->ConsentText);
        $this->assertNotEmpty($host->MandateReference);

        $mail = $this->findEmail('nora@example.org');
        $this->assertSame(1, preg_match('#href="[^"]*/(anmeldung/bestaetigen/\d+/[a-f0-9]+)"#', $mail['Content'], $m));
        $this->assertSame(200, $this->get($m[1])->getStatusCode());
        $this->assertSame('unconfirmed', Host::get()->byID($host->ID)->Status, 'Opening the link alone must not confirm');
        $this->post($m[1], ['SecurityID' => SecurityToken::inst()->getValue()]);
        $this->assertSame('pending', Host::get()->byID($host->ID)->Status);
        $this->assertEmailSent('operator@example.org');
        $this->assertSame(404, $this->get('anmeldung/bestaetigen/' . $host->ID . '/falsch')->getStatusCode());
    }

    public function testApplicationErrors(): void
    {
        $cases = [
            'ConsentData' => ['ConsentData' => ''],
            'Mandate' => ['Mandate' => ''],
            'Iban' => ['Iban' => 'DE00 1234'],
            'AdfcNumber' => ['IsAdfc' => '1', 'AdfcNumber' => ''],
            'EmailPrivate' => ['EmailPrivate' => 'nora'],
            'PlacesHouse' => ['PlacesHouse' => '0'],
        ];
        foreach ($cases as $field => $change) {
            $response = $this->send('anmeldung', $change + $this->application());
            $this->assertSame(422, $response->getStatusCode(), $field);
            $this->assertStringContainsString('data-field="' . $field . '"', $response->getBody());
            $this->assertStringContainsString('value="Nora"', $response->getBody());
        }
        $this->assertSame(0, Host::get()->count());
    }

    public function testHostOnlyNeedsNoPayment(): void
    {
        $this->assertSame(302, $this->send('anmeldung', $this->application(['HostOnly' => '1', 'Iban' => '', 'Mandate' => '', 'AccountHolder' => '']))->getStatusCode());
        $host = Host::get()->first();
        $this->assertTrue((bool) $host->HostOnly);
        $this->assertFalse($host->hasMandate());
        $this->assertFalse((bool) $host->StartsNow);
    }

    public function testBotsAndMissingToken(): void
    {
        $this->assertSame(422, $this->send('anmeldung', $this->application() + ['Website' => 'http://spam'])->getStatusCode());
        $this->assertSame(422, $this->post('anmeldung', ['Website' => 'x', 'SecurityID' => SecurityToken::inst()->getValue()] + $this->application())->getStatusCode());
        $this->assertSame(0, Host::get()->count());
        SecurityToken::enable();
        $this->assertSame(400, $this->post('anmeldung', ['SecurityID' => 'falsch'] + $this->application())->getStatusCode());
    }

    public function testMemberSendsChange(): void
    {
        $host = Support::host(['PlacesGarden' => 0]);
        $this->loginHost($host);
        $form = $this->get('mitglieder/eintrag');
        $this->assertStringContainsString('value="' . $host->Phone . '"', $form->getBody());
        $same = $this->application(['HostOnly' => '0', 'FirstName' => 'Erika', 'Surname' => $host->Surname, 'Street' => $host->Street, 'EmailPrivate' => $host->EmailPrivate, 'Phone' => '030 5555555', 'PlacesHouse' => '1', 'Features' => [], 'Persons' => [],
            'PaymentMethod' => 'transfer', 'AccountHolder' => '', 'Iban' => '', 'Latitude' => '53.07', 'Longitude' => '8.8', 'SecurityID' => SecurityToken::inst()->getValue()]);
        $this->assertSame(302, $this->post('mitglieder/eintrag', $same)->getStatusCode());
        $change = ChangeRequest::get()->first();
        $this->assertSame(['Phone' => '030 5555555'], $change->getValues());
        $this->assertStringContainsString('030 5555555', $this->get('mitglieder/eintrag')->getBody());
        $this->assertNotSame('030 5555555', Host::get()->byID($host->ID)->Phone);
    }

    public function testAccessRequestTellsNothing(): void
    {
        $host = Support::host(['EmailPrivate' => 'da@example.org']);
        $hit = $this->send('rueckmeldung', ['Number' => (string) $host->Number, 'Email' => 'DA@example.org']);
        $this->assertEmailSent('da@example.org', null, 'Ihr Zugang zum DACHGEBER');
        $this->clearEmails();
        $miss = $this->send('rueckmeldung', ['Number' => (string) $host->Number, 'Email' => 'jemand@example.org']);
        $this->assertNull($this->findEmail('jemand@example.org'));
        $this->assertSame([$hit->getStatusCode(), $hit->getHeader('Location')], [$miss->getStatusCode(), $miss->getHeader('Location')]);
    }

    public function testResignationWithoutLogin(): void
    {
        $host = Support::host(['Surname' => 'Gehtweg']);
        $this->assertSame(302, $this->send('austritt', ['Number' => (string) $host->Number, 'Name' => 'Erika Gehtweg', 'Email' => 'e@example.org', 'Message' => ''])->getStatusCode());
        $resignation = Resignation::get()->first();
        $this->assertSame((int) $host->ID, (int) $resignation->HostID);
        $this->assertEmailSent('e@example.org', null, 'Wir haben Ihren Austritt erhalten');
        $this->assertSame('active', Host::get()->byID($host->ID)->Status);
    }
}
