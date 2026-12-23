<?php

declare(strict_types=1);

namespace App\Tests\Membership;

use App\Directory\Edition;
use App\Directory\EditionBuilder;
use App\Directory\Geocoder;
use App\Directory\GeoFiles;
use App\Directory\HostSearch;
use App\Directory\RegionCounter;
use App\Import\HostImporter;
use App\Membership\Host;
use App\Membership\HostInput;
use App\Tests\AppSapphireTest;
use App\Tests\FakeGeocoder;
use App\Tests\Support;
use LogicException;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Security\Member;

class ImportAndDirectoryTest extends AppSapphireTest
{
    protected $usesDatabase = true;

    private const CSV = <<<'CSV'
        DG-Nr;Name;Straße;PLZ;Ort;Land;E-Mail 1;E-Mail 2;Tel 1;Breite;Länge;Haus;Garten;Anmerkungen;Weitere Personen;Status;ADFC-Nr;IBAN;Mandatsreferenz;Mandatsdatum;Quatsch
        12;Beispiel, Erika;Musterstr. 1;1067;Dresden;D;e@example.org;erika@example.org;0351 1;13,74;51,05;2;1;Du, FK, Klingel links;Kim, Alex Muster;;12345678;DE89370400440532013000;ALT-1;01.02.2015;x
        13;Max von der Heide;Weg 2;1010;Wien;A;;kaputt;01 2;48,2;16,37;0;3;;;NG;;;;;
        12;Doppelt, Dora;X;28199;Bremen;D;;;;;;;;;;;;;;;
        ;Ohne Nummer;X;28199;Bremen;D;;;;;;;;;;;;;;;
        14;Neu, Nora;X 3;28199;Bremen;D;;;;0;0;1;0;;;;123;DE00;R;01.01.2020;
        CSV;

    protected function setUp(): void
    {
        parent::setUp();
        Support::config();
        Injector::inst()->registerService(new FakeGeocoder(), Geocoder::class);
        RegionCounter::flushCounts();
    }

    public function testImport(): void
    {
        $importer = HostImporter::create();
        $check = $importer->run(self::CSV, true, true, true);
        $this->assertSame([3, 2, 0], [$check->created, $check->skipped, Host::get()->count()]);

        $report = $importer->run(self::CSV, true, true, false);
        $this->assertSame([3, 0, 2, 1], [$report->created, $report->updated, $report->skipped, $report->withoutPoint]);
        $text = $report->text();
        foreach (['Quatsch', 'vertauscht', 'DG-Nummer steht schon in Zeile 2', 'keine gültige DG-Nummer', '„kaputt“ ist ungültig', 'IBAN ist ungültig', 'nicht 8 Ziffern'] as $needle) {
            $this->assertStringContainsString($needle, $text);
        }

        $erika = Host::get()->filter('Number', 12)->first();
        $this->assertSame(['Erika', 'Beispiel', '01067', 'DE'], [$erika->FirstName, $erika->Surname, $erika->PostalCode, $erika->Country]);
        $this->assertEqualsWithDelta(51.05, (float) $erika->Latitude, 0.0001);
        $this->assertSame(['dusche', 'keller'], $erika->getFeatureCodes());
        $this->assertSame('Klingel links', $erika->Notes);
        $this->assertSame([['FirstName' => 'Kim', 'Surname' => 'Beispiel'], ['FirstName' => 'Alex', 'Surname' => 'Muster']], HostInput::current($erika, 'Persons'));
        $this->assertTrue($erika->hasMandate());
        $this->assertTrue((bool) $erika->MandateUsed);
        $this->assertSame('2015-02-01', $erika->MandateSignedOn);
        $this->assertTrue($erika->hasDirectoryAccess());

        $max = Host::get()->filter('Number', 13)->first();
        $this->assertSame(['Max', 'von der Heide', 'AT', true], [$max->FirstName, $max->Surname, $max->Country, (bool) $max->HostOnly]);
        $this->assertFalse($max->hasDirectoryAccess());

        // No side effects: no accounts, no dues.
        $this->assertSame(0, Member::get()->filter('Email', 'erika@example.org')->count());
        $this->assertSame(0, $erika->Dues()->count());
    }

    public function testImportIsRepeatable(): void
    {
        $importer = HostImporter::create();
        $importer->run(self::CSV, true, true, false);
        $again = $importer->run(self::CSV, true, true, false);
        $this->assertSame([0, 0, 3], [$again->created, $again->updated, $again->unchanged]);
        $changed = $importer->run(str_replace('0351 1', '0351 2', self::CSV), true, true, false);
        $this->assertSame([0, 1], [$changed->created, $changed->updated]);
        $kept = $importer->run(str_replace('0351 1', '0351 3', self::CSV), false, true, false);
        $this->assertSame(0, $kept->updated);
        $this->assertSame('0351 2', Host::get()->filter('Number', 12)->first()->Phone);
    }

    public function testImportWithoutConsentStaysHidden(): void
    {
        HostImporter::create()->run(self::CSV, true, false, false);
        $this->assertSame(3, Host::get()->count());
        $this->assertSame(0, Host::listed()->count());
        $this->expectException(LogicException::class);
        HostImporter::create()->run("Foo;Bar\n1;2\n", true, true, false);
    }

    public function testSearchByDistanceAndEquipment(): void
    {
        $near = Support::host(['PlacesGarden' => 1, 'Features' => '|dusche|keller|']);
        $far = Support::host(['City' => 'Achim', 'PostalCode' => '28832', 'Latitude' => 53.014, 'Longitude' => 9.03, 'Features' => '|dusche|']);
        Support::host(['Status' => 'suspended']);
        Support::host(['ShowInPortal' => false]);
        $ids = static fn (HostSearch $s): array => array_map(static fn (array $r): int => (int) $r['host']->ID, $s->results());
        $this->assertSame([$near->ID, $far->ID], $ids(new HostSearch('Bremen', 20)));
        $this->assertSame([$near->ID], $ids(new HostSearch('28199', 10)));
        $this->assertSame([$near->ID], $ids(new HostSearch('Bremen', 20, false, ['keller'])));
        $this->assertSame([$near->ID], $ids(new HostSearch('Bremen', 20, true)));
        $this->assertTrue((new HostSearch('Nirgendwo'))->placeUnknown());
        $this->assertSame([], (new HostSearch('Nirgendwo'))->results());
        $before = FakeGeocoder::$calls;
        (new HostSearch('achim'))->centre();
        $this->assertSame($before, FakeGeocoder::$calls, 'Known places are not sent to the map service');
    }

    public function testPublicNumbersNeverPointToOnePlace(): void
    {
        for ($i = 0; $i < 6; $i++) {
            Support::host(['Latitude' => 53.07 + $i / 100]);
        }
        Support::host(['Latitude' => 48.14, 'Longitude' => 11.58, 'City' => 'München']);
        Support::host(['Country' => 'NL', 'Latitude' => 52.3, 'Longitude' => 4.9]);
        RegionCounter::flushCounts();
        $summary = RegionCounter::create()->summary();
        $this->assertSame([8, 1], [$summary['total'], $summary['abroad']]);
        $this->assertCount(1, $summary['regions']);
        $this->assertSame(['Bremen', 6], [$summary['regions'][0]['name'], $summary['regions'][0]['count']]);
        $this->assertSame([RegionCounter::project(53.08, 8.85)[0], RegionCounter::project(53.08, 8.85)[1]], [$summary['regions'][0]['x'], $summary['regions'][0]['y']]);
    }

    public function testEditionFiles(): void
    {
        Support::host(['Surname' => 'O\'Neil & Söhne', 'Notes' => '<b>x</b>']);
        Support::host(['ShowInPortal' => false, 'Surname' => 'Versteckt']);
        $gpx = GeoFiles::create()->gpx('Test');
        $this->assertSame(1, count((new \SimpleXMLElement($gpx))->wpt));
        $this->assertStringNotContainsString('Versteckt', $gpx);

        $edition = Edition::create(['Title' => '2027-1']);
        $edition->write();
        EditionBuilder::create()->build($edition);
        $this->assertSame(1, (int) $edition->Entries);
        $this->assertStringStartsWith('%PDF', (string) $edition->Pdf()->getString());
        $this->assertStringStartsWith('PK', (string) $edition->Kmz()->getString());
        $this->assertSame('protected', $edition->Pdf()->File->getVisibility());
        // Building again replaces the files.
        $first = $edition->PdfID;
        EditionBuilder::create()->build($edition);
        $this->assertSame($first, $edition->PdfID);
        $this->assertSame($edition->ID, Edition::newest()->ID);
    }
}
