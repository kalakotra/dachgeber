<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Import\Abbreviations;
use App\Import\ColumnMap;
use App\Import\CsvReader;
use App\Membership\HostInput;
use App\Support\Cipher;
use App\Support\Countries;
use App\Support\Iban;
use App\Support\Money;
use App\Tests\Support;
use SilverStripe\Dev\SapphireTest;

class ParsingTest extends SapphireTest
{
    public function testIban(): void
    {
        $this->assertTrue(Iban::isValid('DE89 3704 0044 0532 0130 00'));
        $this->assertTrue(Iban::isValid(Support::IBAN_2));
        $this->assertFalse(Iban::isValid('DE89 3704 0044 0532 0130 01'));
        $this->assertFalse(Iban::isValid('DE8937040044053201300'));
        $this->assertFalse(Iban::isValid('US64SVBKUS6S3300958879'));
        $this->assertSame('DE… 3000', Iban::mask(Support::IBAN));
    }

    public function testCipherRoundTripAndTamperDetection(): void
    {
        $stored = Cipher::encrypt(Support::IBAN);
        $this->assertStringNotContainsString('3704', $stored);
        $this->assertSame(Support::IBAN, Cipher::decrypt($stored));
        $raw = base64_decode($stored);
        $raw[strlen($raw) - 1] = chr(ord($raw[strlen($raw) - 1]) ^ 1);
        $this->expectException(\RuntimeException::class);
        Cipher::decrypt(base64_encode($raw));
    }

    public function testAbbreviations(): void
    {
        [$features, $notes, $places] = Abbreviations::parse('Du, FK NR; KW!, HBf 2 km, S von München, H:3, G:2');
        $this->assertSame(['dusche', 'keller', 'kinder', 'nichtraucher'], $features);
        $this->assertSame('HBf 2 km, S von München', $notes);
        $this->assertSame(['garden' => 2, 'house' => 3], $places);
    }

    public function testCsvEncodingsAndSeparators(): void
    {
        [$header, $rows] = CsvReader::read(mb_convert_encoding("DG-Nr;Name;PLZ;Ort\r\n7;\"Müller; Jörg\";01067;Köln\r\n", 'Windows-1252', 'UTF-8'));
        $this->assertSame(['DG-Nr', 'Name', 'PLZ', 'Ort'], $header);
        $this->assertSame(['7', 'Müller; Jörg', '01067', 'Köln'], $rows[0]);
        [, $rows] = CsvReader::read("\xEF\xBB\xBFKNr\tName\n1\tA B\n");
        $this->assertSame(['1', 'A B'], $rows[0]);
    }

    public function testColumnMap(): void
    {
        $map = new ColumnMap(['KNr', 'Vorname', 'Name', 'Straße', 'PLZ', 'Ort', 'E-Mail 1', 'E-Mail 2', 'Lieblingsfarbe']);
        $this->assertSame([], $map->missing());
        $this->assertSame(['Lieblingsfarbe'], $map->unknown);
        $this->assertSame(2, $map->columns['Surname']);
        $this->assertSame(['DG-Nr', 'PLZ', 'Ort', 'Name oder Nachname'], (new ColumnMap(['Foo']))->missing());
    }

    public function testCountriesAndMoney(): void
    {
        $this->assertSame('DE', Countries::code('D'));
        $this->assertSame('AT', Countries::code('Österreich'));
        $this->assertSame('DE', array_key_first(Countries::options()));
        $this->assertNull(Countries::code('Mordor'));
        $this->assertSame("18\u{00A0}€", Money::format(1800));
        $this->assertSame("12,50\u{00A0}€", Money::format(1250));
    }

    public function testInputMessages(): void
    {
        [$values, $errors] = HostInput::read(['PostalCode' => '123', 'Country' => 'DE', 'Phone' => 'abc', 'Iban' => 'DE00', 'PlacesHouse' => '0', 'PlacesGarden' => '', 'Latitude' => '53,07', 'Longitude' => ''],
            ['PostalCode', 'Country', 'Phone', 'Iban', 'PlacesHouse', 'PlacesGarden', 'Latitude', 'Longitude']);
        $this->assertEqualsCanonicalizing(['PostalCode', 'Phone', 'Iban', 'PlacesHouse', 'Latitude'], array_keys($errors));
        $this->assertSame(53.07, $values['Latitude']);
    }
}
