<?php

declare(strict_types=1);

namespace App\Import;

use App\Billing\MandateService;
use App\Membership\Host;
use App\Membership\HostFeature;
use App\Membership\HostStatus;
use App\Membership\HouseholdPerson;
use App\Membership\MembershipService;
use App\Support\Cipher;
use App\Support\Countries;
use App\Support\Iban;
use DateTimeImmutable;
use LogicException;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\DB;

/**
 * Existing members from a CSV file. The DG number identifies an entry, so a file can be imported again.
 * Import sends no mails and creates no logins or dues; members get in with „Zugang anfordern“ or an invitation.
 */
class HostImporter
{
    use Injectable;

    private const BATCH = 200;

    /** @param bool $showInPortal the operator states that the members agreed to be listed */
    public function run(string $csv, bool $updateExisting, bool $showInPortal, bool $dryRun): ImportReport
    {
        Environment::increaseTimeLimitTo(900);
        [$header, $rows] = CsvReader::read($csv);
        $map = new ColumnMap($header);
        if (($missing = $map->missing()) !== []) {
            throw new LogicException('In der Datei fehlen Spalten: ' . implode(', ', $missing) . '.');
        }
        $report = new ImportReport();
        if ($map->unknown !== []) {
            $report->notes[] = 'Nicht übernommene Spalten: ' . implode(', ', $map->unknown);
        }
        if ($map->has('Iban') && !Cipher::isAvailable()) {
            $report->notes[] = 'Bankdaten werden nicht übernommen, weil DATA_ENCRYPTION_KEY in der .env fehlt. Alle zahlen dann per Überweisung.';
        }
        $seen = [];
        foreach (array_chunk($rows, self::BATCH, true) as $batch) {
            $work = function () use ($batch, $map, $updateExisting, $showInPortal, $dryRun, $report, &$seen): void {
                foreach ($batch as $index => $row) {
                    if (implode('', $row) !== '') {
                        $this->importRow($index + 2, $row, $map, $updateExisting, $showInPortal, $dryRun, $report, $seen);
                    }
                }
            };
            $dryRun ? $work() : DB::get_conn()->withTransaction($work);
        }

        return $report;
    }

    /**
     * @param array<int,string> $row
     * @param array<int,int> $seen number => line
     */
    private function importRow(int $line, array $row, ColumnMap $map, bool $update, bool $show, bool $dryRun, ImportReport $report, array &$seen): void
    {
        $get = static fn (string $field): string => $map->value($row, $field);
        $number = ctype_digit($get('Number')) ? (int) $get('Number') : 0;
        $where = sprintf('Zeile %d%s', $line, $number > 0 ? ' (DG-Nr. ' . $number . ')' : '');
        [$first, $last] = $map->has('FullName') ? $this->splitName($get('FullName')) : [$get('FirstName'), $get('Surname')];

        $problem = match (true) {
            $number < 1 => 'keine gültige DG-Nummer',
            isset($seen[$number]) => 'DG-Nummer steht schon in Zeile ' . $seen[$number],
            $last === '' => 'kein Name',
            $get('PostalCode') === '' || $get('City') === '' => 'PLZ oder Ort fehlt',
            default => null,
        };
        if ($problem !== null) {
            $report->problems[] = "$where: $problem";
            $report->skipped++;

            return;
        }
        $seen[$number] = $line;
        $host = Host::get()->filter('Number', $number)->first();
        if ($host !== null && !$update) {
            $report->unchanged++;

            return;
        }
        if ($host !== null && $host->getStatusEnum() === HostStatus::Left) {
            $report->problems[] = "$where: ist ausgetreten und bleibt es";
            $report->skipped++;

            return;
        }
        $isNew = $host === null;
        $host ??= Host::create(['Number' => $number, 'Status' => HostStatus::Active->value, 'ShowInPortal' => false]);

        $country = Countries::code($get('Country'));
        if ($country === null) {
            $report->problems[] = sprintf('%s: Land „%s“ unbekannt, als Deutschland übernommen', $where, $get('Country'));
        }
        [$features, $notes, $places] = Abbreviations::parse($get('Notes'));
        $values = [
            'FirstName' => $first,
            'Surname' => $last,
            'Street' => trim($get('Street') . ' ' . $get('HouseNumber')),
            'PostalCode' => $this->postalCode($get('PostalCode'), $country ?? 'DE'),
            'City' => $get('City'),
            'Country' => $country ?? 'DE',
        ];
        // Optional columns only overwrite when the file has them.
        foreach (['District', 'Region', 'Phone', 'Mobile'] as $field) {
            if ($map->has($field)) {
                $values[$field] = $get($field);
            }
        }
        if ($map->has('Salutation')) {
            $values['Salutation'] = in_array($get('Salutation'), ['Frau', 'Herr', 'Familie'], true) ? $get('Salutation') : '';
        }
        foreach (['EmailPublic', 'EmailPrivate'] as $field) {
            if ($map->has($field)) {
                $email = $get($field);
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $report->problems[] = sprintf('%s: E-Mail „%s“ ist ungültig und wird ausgelassen', $where, $email);
                    $email = '';
                }
                // A login address someone already uses must be changed by the member, not by a file.
                if (!($field === 'EmailPrivate' && $host->MemberID)) {
                    $values[$field] = $field === 'EmailPrivate' ? mb_strtolower($email) : $email;
                }
            }
        }
        if ($map->has('Notes')) {
            $values['Notes'] = $notes;
            $values['Features'] = HostFeature::encode($features);
        }
        foreach (['PlacesHouse' => 'house', 'PlacesGarden' => 'garden'] as $field => $key) {
            if ($map->has($field) || isset($places[$key])) {
                $values[$field] = min(99, (int) ($map->has($field) && $get($field) !== '' ? $get($field) : ($places[$key] ?? 0)));
            }
        }
        if ($map->has('Status')) {
            $values['HostOnly'] = in_array(mb_strtolower($get('Status')), ['ng', 'nur-gastgeber', 'nurgastgeber', 'nur gastgeber', 'ja', 'x', '1', 'passiv'], true);
        }
        if ($map->has('AdfcNumber')) {
            $adfc = (string) preg_replace('/\D/', '', $get('AdfcNumber'));
            $values['IsAdfc'] = strlen($adfc) === 8;
            $values['AdfcNumber'] = strlen($adfc) === 8 ? $adfc : '';
            if ($adfc !== '' && strlen($adfc) !== 8) {
                $report->problems[] = "$where: ADFC-Nummer hat nicht 8 Ziffern, Beitrag ohne ADFC-Ermäßigung";
            }
        }
        $point = $this->point($get('Latitude'), $get('Longitude'), $country ?? 'DE', $where, $report);
        if ($point !== null) {
            [$values['Latitude'], $values['Longitude']] = $point;
        }
        if ($show) {
            $values['ShowInPortal'] = true;
        }
        if ($isNew && empty($values['HostOnly'])) {
            $values['AccessFrom'] = Host::today();
        }

        foreach ($values as $field => $value) {
            $host->$field = in_array($field, ['Latitude', 'Longitude'], true) ? number_format((float) $value, 6, '.', '') : $value;
        }
        $bankChanged = $this->bankData($host, $get, $where, $report);
        $persons = $map->has('Persons') ? $this->persons($get('Persons'), $last) : null;
        $personsChanged = $persons !== null && $persons !== array_map(
            static fn (HouseholdPerson $p): array => ['FirstName' => (string) $p->FirstName, 'Surname' => (string) $p->Surname],
            $isNew ? [] : $host->Persons()->toArray(),
        );

        if (!$host->hasLocation()) {
            $report->withoutPoint++;
        }
        $changed = $isNew || $bankChanged || $personsChanged || array_filter(
            array_keys($host->getChangedFields(true, Host::CHANGE_VALUE)),
            static fn (string $f): bool => !in_array($f, ['Latitude', 'Longitude'], true) || abs((float) $host->getChangedFields()[$f]['before'] - (float) $host->$f) > 0.0000005,
        ) !== [];
        if (!$changed) {
            $report->unchanged++;

            return;
        }
        $isNew ? $report->created++ : $report->updated++;
        if (!$dryRun) {
            $host->write();
            if ($personsChanged) {
                MembershipService::create()->replacePersons($host, $persons);
            }
        }
    }

    /** @param callable(string): string $get */
    private function bankData(Host $host, callable $get, string $where, ImportReport $report): bool
    {
        $iban = Iban::normalise($get('Iban'));
        $wantsTransfer = str_contains(mb_strtolower($get('PaymentMethod')), 'überw') || str_contains(mb_strtolower($get('PaymentMethod')), 'ueberw');
        if ($iban === '' || $wantsTransfer || $host->HostOnly || !Cipher::isAvailable()) {
            return false;
        }
        if (!Iban::isValid($iban)) {
            $report->problems[] = "$where: IBAN ist ungültig, zahlt per Überweisung";

            return false;
        }
        $reference = $get('MandateReference');
        $signed = $this->date($get('MandateSignedOn'));
        if ($reference === '' || $signed === null) {
            // Without the old reference and date the bank data cannot be used for a debit.
            $report->problems[] = "$where: Mandatsreferenz oder Mandatsdatum fehlt, zahlt per Überweisung";

            return false;
        }
        if ($host->IbanEncrypted && $host->MandateReference === $reference && $host->getIban() === $iban) {
            return false;
        }
        MandateService::create()->sign($host, $iban, $get('AccountHolder') ?: $host->getFullName(), $get('Bic'), mb_substr($reference, 0, 35), $signed, true);

        return true;
    }

    /** @return array{0:string,1:string}|null */
    private function point(string $lat, string $lon, string $country, string $where, ImportReport $report): ?array
    {
        $lat = str_replace(',', '.', $lat);
        $lon = str_replace(',', '.', $lon);
        if (!is_numeric($lat) || !is_numeric($lon) || ((float) $lat === 0.0 && (float) $lon === 0.0)) {
            return null;
        }
        // The old form had the two labels mixed up.
        $isGermany = static fn (float $a, float $o): bool => $a > 47 && $a < 55.2 && $o > 5.5 && $o < 15.3;
        if ($country === 'DE' && !$isGermany((float) $lat, (float) $lon)) {
            if (!$isGermany((float) $lon, (float) $lat)) {
                $report->problems[] = "$where: Koordinaten liegen nicht in Deutschland und werden ausgelassen";

                return null;
            }
            $report->notes[] = "$where: Breite und Länge waren vertauscht, korrigiert";
            [$lat, $lon] = [$lon, $lat];
        }
        if (abs((float) $lat) > 90 || abs((float) $lon) > 180) {
            $report->problems[] = "$where: Koordinaten sind ungültig und werden ausgelassen";

            return null;
        }

        return [$lat, $lon];
    }

    /** @return array{0:string,1:string} „Muster, Erika“ or „Erika Muster“ */
    private function splitName(string $name): array
    {
        if (str_contains($name, ',')) {
            [$last, $first] = array_map('trim', explode(',', $name, 2));

            return [$first, $last];
        }
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $last = (string) array_pop($parts);
        // „von der Heide“ belongs together.
        while ($parts !== [] && count($parts) > 1 && preg_match('/^(von|van|der|den|de|zu|zum|zur|vom)$/iu', (string) end($parts))) {
            $last = array_pop($parts) . ' ' . $last;
        }

        return [implode(' ', $parts), $last];
    }

    /** @return list<array{FirstName:string,Surname:string}> */
    private function persons(string $text, string $surname): array
    {
        $persons = [];
        foreach (preg_split('/\s*(?:[,;&+\/]|\bund\b)\s*/u', trim((string) preg_replace('/^z:\s*/i', '', $text))) ?: [] as $name) {
            if ($name === '') {
                continue;
            }
            [$first, $last] = $this->splitName($name);
            $persons[] = $first === '' ? ['FirstName' => $last, 'Surname' => $surname] : ['FirstName' => $first, 'Surname' => $last];
        }

        return array_slice($persons, 0, HouseholdPerson::MAX_PER_HOST);
    }

    /** Excel drops the leading zero of eastern German codes. */
    private function postalCode(string $code, string $country): string
    {
        $code = trim((string) preg_replace('/^[A-Z]{1,2}-/', '', $code));

        return $country === 'DE' && preg_match('/^\d{4}$/', $code) ? '0' . $code : $code;
    }

    private function date(string $value): ?string
    {
        foreach (['!d.m.Y', '!Y-m-d', '!d.m.y'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, trim($value));
            if ($date !== false && $date->format(ltrim($format, '!')) === trim($value)) {
                return $date->format('Y-m-d');
            }
        }
        $date = DateTimeImmutable::createFromFormat('!j.n.Y', trim($value));

        return $date === false ? null : $date->format('Y-m-d');
    }
}
