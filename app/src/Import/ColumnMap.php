<?php

declare(strict_types=1);

namespace App\Import;

/** Recognises the columns by name, whatever their order. Unknown columns are reported, not guessed. */
final class ColumnMap
{
    private const NAMES = [
        'Number' => ['dgnr', 'dgnummer', 'dgmitgliedsnummer', 'knr', 'dgknr', 'nr', 'nummer', 'mitgliedsnummer', 'kundennummer'],
        'Salutation' => ['anrede'],
        'FirstName' => ['vorname'],
        'Surname' => ['nachname', 'familienname', 'zuname'],
        'FullName' => ['name', 'vorundnachname'],
        'Street' => ['strasse', 'strassehausnummer', 'strasseundhausnummer', 'adresse', 'anschrift', 'str'],
        'HouseNumber' => ['hausnummer', 'hausnr', 'hnr'],
        'PostalCode' => ['plz', 'postleitzahl'],
        'City' => ['ort', 'stadt', 'wohnort'],
        'District' => ['ortsteil', 'ot', 'vorort', 'ortsteilvorort', 'stadtteil'],
        'Region' => ['bundesland', 'kanton', 'region', 'bundeslandkantonprovinz'],
        'Country' => ['land', 'staat'],
        'EmailPublic' => ['email1', 'mail1', 'emailmitglieder'],
        'EmailPrivate' => ['email2', 'mail2', 'email', 'mail', 'emailintern'],
        'Phone' => ['tel1', 'telefon1', 'telefon', 'tel', 'festnetz'],
        'Mobile' => ['tel2', 'telefon2', 'handy', 'mobil', 'hdy'],
        'Latitude' => ['breite', 'lat', 'latitude', 'geobreite', 'breitengrad', 'geogrbreite'],
        'Longitude' => ['laenge', 'lon', 'lng', 'long', 'longitude', 'geolaenge', 'laengengrad', 'geogrlaenge'],
        'PlacesHouse' => ['h', 'haus', 'hausplaetze', 'plaetzehaus', 'maxhausplaetze', 'plaetzeimhaus'],
        'PlacesGarden' => ['g', 'garten', 'gartenplaetze', 'plaetzegarten', 'maxgartenplaetze', 'plaetzeimgarten', 'zelte'],
        'Notes' => ['anmerkungen', 'anmerkung', 'bemerkungen', 'bemerkung', 'abkuerzungen', 'anmerkungenabkuerzungen', 'info'],
        'Persons' => ['weiterepersonen', 'personen', 'haushalt', 'zusatzpersonen', 'z'],
        'Status' => ['status', 'ng', 'nurgastgeber', 'art'],
        'AdfcNumber' => ['adfcnr', 'adfcnummer', 'adfcmitgliedsnummer', 'adfc'],
        'PaymentMethod' => ['zahlungsart', 'zahlung', 'zahlweise'],
        'Iban' => ['iban'],
        'Bic' => ['bic'],
        'AccountHolder' => ['kontoinhaber', 'kontoinhaberin', 'inhaber'],
        'MandateReference' => ['mandatsreferenz', 'mandatsref', 'mandat', 'mandatsnummer'],
        'MandateSignedOn' => ['mandatsdatum', 'mandatvom', 'unterschriftsdatum'],
    ];

    /** @var array<string,int> field => column */
    public readonly array $columns;

    /** @var list<string> */
    public readonly array $unknown;

    /** @param list<string> $header */
    public function __construct(array $header)
    {
        $columns = [];
        $unknown = [];
        foreach ($header as $index => $name) {
            $key = self::key($name);
            $match = null;
            foreach (self::NAMES as $field => $names) {
                if (in_array($key, $names, true)) {
                    $match = $field;
                    break;
                }
            }
            if ($match !== null && !isset($columns[$match])) {
                $columns[$match] = $index;
            } elseif ($name !== '') {
                $unknown[] = $name;
            }
        }
        // A plain „Name“ next to „Vorname“ is the surname.
        if (isset($columns['FullName'], $columns['FirstName']) && !isset($columns['Surname'])) {
            $columns['Surname'] = $columns['FullName'];
            unset($columns['FullName']);
        }
        $this->columns = $columns;
        $this->unknown = $unknown;
    }

    /** @return list<string> German names of columns the import cannot do without */
    public function missing(): array
    {
        $missing = [];
        foreach (['Number' => 'DG-Nr', 'PostalCode' => 'PLZ', 'City' => 'Ort'] as $field => $label) {
            if (!isset($this->columns[$field])) {
                $missing[] = $label;
            }
        }
        if (!isset($this->columns['FullName']) && !isset($this->columns['Surname'])) {
            $missing[] = 'Name oder Nachname';
        }

        return $missing;
    }

    /** @param array<int,string> $row */
    public function value(array $row, string $field): string
    {
        return isset($this->columns[$field]) ? ($row[$this->columns[$field]] ?? '') : '';
    }

    public function has(string $field): bool
    {
        return isset($this->columns[$field]);
    }

    private static function key(string $name): string
    {
        $name = strtr(mb_strtolower($name), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);

        return (string) preg_replace('/[^a-z0-9]+/', '', $name);
    }
}
