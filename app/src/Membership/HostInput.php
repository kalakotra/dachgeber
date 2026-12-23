<?php

declare(strict_types=1);

namespace App\Membership;

use App\Support\Countries;
use App\Support\Iban;

/** The one place that knows, cleans and checks the fields a member can fill in (application, „Mein Eintrag“, import). */
final class HostInput
{
    /** name => [label, input type, autocomplete, required, max length, hint] */
    public const FIELDS = [
        'Salutation' => ['Anrede (freiwillig)', 'select', 'honorific-prefix', false, 20, ''],
        'FirstName' => ['Vorname', 'text', 'given-name', true, 80, ''],
        'Surname' => ['Nachname', 'text', 'family-name', true, 80, ''],
        'Street' => ['Straße und Hausnummer', 'text', 'street-address', true, 160, ''],
        'District' => ['Ortsteil (freiwillig)', 'text', 'off', false, 120, ''],
        'PostalCode' => ['PLZ', 'text', 'postal-code', true, 16, ''],
        'City' => ['Ort', 'text', 'address-level2', true, 120, ''],
        'Region' => ['Bundesland oder Kanton (freiwillig)', 'text', 'address-level1', false, 120, ''],
        'Country' => ['Land', 'select', 'country', true, 2, ''],
        'EmailPrivate' => ['E-Mail für Login und Post von uns', 'email', 'email', true, 254, 'Sehen andere Mitglieder nicht'],
        'EmailPublic' => ['E-Mail für Mitglieder (freiwillig)', 'email', 'off', false, 254, ''],
        'Phone' => ['Telefon', 'tel', 'tel', true, 40, ''],
        'Mobile' => ['Handy (freiwillig)', 'tel', 'off', false, 40, ''],
        'PlacesHouse' => ['Plätze im Haus', 'number', 'off', true, 3, ''],
        'PlacesGarden' => ['Kleinzelte im Garten', 'number', 'off', false, 3, ''],
        'Latitude' => ['Breite (Dezimalgrad)', 'text', 'off', false, 12, 'In Deutschland zwischen 47 und 55'],
        'Longitude' => ['Länge (Dezimalgrad)', 'text', 'off', false, 12, 'In Deutschland zwischen 6 und 15'],
        'Notes' => ['Was Gäste noch wissen sollten (freiwillig)', 'textarea', 'off', false, 1000, ''],
        'AdfcNumber' => ['ADFC-Mitgliedsnummer', 'text', 'off', false, 8, '8 Ziffern'],
        'AccountHolder' => ['Kontoinhaber*in', 'text', 'off', false, 120, ''],
        'Iban' => ['IBAN', 'text', 'off', false, 42, 'Auch Konten aus anderen SEPA-Ländern'],
        'Bic' => ['BIC (freiwillig)', 'text', 'off', false, 11, ''],
    ];

    private const OTHER_LABELS = [
        'Features' => 'Ausstattung', 'Persons' => 'Haushalt', 'IsAdfc' => 'ADFC-Vollmitglied', 'HostOnly' => 'Nur-Gastgeber',
        'PaymentMethod' => 'Zahlungsart', 'IbanEncrypted' => 'IBAN',
    ];

    public const PLACES_MAX = 99;

    public static function label(string $name): string
    {
        return trim(str_replace('(freiwillig)', '', self::FIELDS[$name][0] ?? self::OTHER_LABELS[$name] ?? $name));
    }

    /**
     * Cleans text input and checks each field on its own.
     *
     * @param array<string,mixed> $raw
     * @param list<string> $names fields to look at
     * @return array{0:array<string,mixed>,1:array<string,string>} values, errors by field
     */
    public static function read(array $raw, array $names): array
    {
        $values = [];
        $errors = [];
        foreach ($names as $name) {
            [$label, $type, , $required, $max] = self::FIELDS[$name];
            $given = is_scalar($raw[$name] ?? null) ? (string) $raw[$name] : '';
            // Control characters would break the SEPA, GPX and CSV files.
            $value = trim((string) preg_replace($type === 'textarea' ? '/[^\P{C}\n]/u' : '/\p{C}+/u', '', str_replace("\r\n", "\n", $given)));
            $plain = self::label($name);
            if ($value === '' && $required) {
                $errors[$name] = $type === 'select' ? "Bitte wählen Sie „{$plain}“ aus." : "Bitte füllen Sie „{$plain}“ aus.";
            } elseif (mb_strlen($value) > $max) {
                $errors[$name] = sprintf('„%s“ darf höchstens %d Zeichen haben.', $plain, $max);
            } elseif ($value !== '') {
                [$value, $error] = self::check($name, $type, $value);
                if ($error !== null) {
                    $errors[$name] = $error;
                }
            }
            $values[$name] = $value === '' && $type === 'number' && !isset($errors[$name]) ? 0 : $value;
        }
        if (($values['Country'] ?? '') === 'DE' && !isset($errors['PostalCode']) && isset($values['PostalCode']) && !preg_match('/^\d{5}$/', (string) $values['PostalCode'])) {
            $errors['PostalCode'] = 'Eine deutsche PLZ hat fünf Ziffern.';
        }
        if (isset($values['PlacesHouse'], $values['PlacesGarden']) && !isset($errors['PlacesHouse'], $errors['PlacesGarden'])
            && (int) $values['PlacesHouse'] + (int) $values['PlacesGarden'] === 0) {
            $errors['PlacesHouse'] ??= 'Bitte bieten Sie mindestens einen Platz im Haus oder im Garten an.';
        }
        if (array_key_exists('Latitude', $values) && (($values['Latitude'] === '') !== (($values['Longitude'] ?? '') === ''))) {
            $errors['Latitude'] ??= 'Bitte geben Sie Breite und Länge an oder lassen Sie beide leer.';
        }

        return [$values, $errors];
    }

    /** @return array{0:mixed,1:?string} */
    private static function check(string $name, string $type, string $value): array
    {
        return match (true) {
            $type === 'email' => [$value, filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Bitte prüfen Sie die E-Mail-Adresse, zum Beispiel name@beispiel.de.'],
            $type === 'tel' => [$value, preg_match('/^[+\d][\d\s()\/.\-]{4,}$/', $value) ? null : 'Bitte geben Sie die Telefonnummer nur mit Ziffern an, zum Beispiel 0421 123456.'],
            $type === 'number' => [ctype_digit($value) ? (int) $value : $value, ctype_digit($value) && (int) $value <= self::PLACES_MAX ? null : 'Bitte geben Sie eine Zahl von 0 bis 99 an.'],
            $name === 'Country' => [strtoupper($value), isset(Countries::options()[strtoupper($value)]) ? null : 'Bitte wählen Sie ein Land aus der Liste.'],
            $name === 'Salutation' => [$value, in_array($value, ['Frau', 'Herr', 'Familie'], true) ? null : 'Bitte wählen Sie eine Anrede aus der Liste.'],
            $name === 'AdfcNumber' => [$value, preg_match('/^\d{8}$/', $value) ? null : 'Die ADFC-Mitgliedsnummer hat 8 Ziffern. Sie steht auf dem ADFC-Ausweis.'],
            $name === 'Iban' => [Iban::normalise($value), Iban::isValid($value) ? null : 'Die IBAN stimmt nicht. Bitte vergleichen Sie sie mit Ihrer Bankkarte.'],
            $name === 'Bic' => [strtoupper($value), preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', strtoupper($value)) ? null : 'Die BIC hat 8 oder 11 Zeichen.'],
            $name === 'Latitude' || $name === 'Longitude' => self::coordinate($value, $name === 'Latitude' ? 90 : 180),
            default => [$value, null],
        };
    }

    /** @return array{0:mixed,1:?string} */
    private static function coordinate(string $value, int $limit): array
    {
        $value = str_replace(',', '.', $value);
        if (!is_numeric($value) || abs((float) $value) > $limit) {
            return [$value, sprintf('Bitte geben Sie Dezimalgrad zwischen −%d und %d an, zum Beispiel 53.0793.', $limit, $limit)];
        }

        return [round((float) $value, 6), null];
    }

    /**
     * @param mixed $raw list of [FirstName, Surname]
     * @return array{0:list<array{FirstName:string,Surname:string}>,1:?string}
     */
    public static function readPersons(mixed $raw): array
    {
        $persons = [];
        $error = null;
        foreach (is_array($raw) ? array_slice(array_values($raw), 0, HouseholdPerson::MAX_PER_HOST) : [] as $row) {
            $clean = static fn (mixed $v): string => is_string($v) ? mb_substr(trim((string) preg_replace('/\p{C}+/u', '', $v)), 0, 80) : '';
            $first = $clean($row['FirstName'] ?? null);
            $last = $clean($row['Surname'] ?? null);
            if ($first === '' && $last === '') {
                continue;
            }
            if ($first === '' || $last === '') {
                $error = 'Bitte geben Sie bei jeder Person Vor- und Nachnamen an.';
            }
            $persons[] = ['FirstName' => $first, 'Surname' => $last];
        }

        return [$persons, $error];
    }

    /** The stored value in the same shape as cleaned input, for comparing and for filling forms. */
    public static function current(Host $host, string $name): mixed
    {
        return match ($name) {
            'Persons' => array_map(
                static fn (HouseholdPerson $p): array => ['FirstName' => (string) $p->FirstName, 'Surname' => (string) $p->Surname],
                $host->Persons()->toArray(),
            ),
            'Features' => $host->getFeatureCodes(),
            'PlacesHouse', 'PlacesGarden' => (int) $host->$name,
            'IsAdfc', 'HostOnly' => (bool) $host->$name,
            'Latitude', 'Longitude' => $host->hasLocation() ? round((float) $host->$name, 6) : '',
            'IbanEncrypted' => (string) $host->IbanMasked,
            default => (string) $host->$name,
        };
    }

    public static function display(string $name, mixed $value): string
    {
        return match ($name) {
            'Persons' => implode(', ', array_map(static fn (array $p): string => $p['FirstName'] . ' ' . $p['Surname'], (array) $value)) ?: 'keine',
            'Features' => implode(', ', array_map(HostFeature::label(...), (array) $value)) ?: 'keine',
            'IsAdfc', 'HostOnly' => $value ? 'ja' : 'nein',
            'Country' => Countries::name((string) $value),
            'PaymentMethod' => $value === Host::SEPA ? 'SEPA-Lastschrift' : 'Überweisung',
            'IbanEncrypted' => str_contains((string) $value, '…') || $value === '' ? ((string) $value ?: 'keine') : 'neues Konto (verschlüsselt)',
            default => (string) $value === '' ? 'leer' : (string) $value,
        };
    }
}
