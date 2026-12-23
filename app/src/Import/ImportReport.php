<?php

declare(strict_types=1);

namespace App\Import;

final class ImportReport
{
    public int $created = 0;
    public int $updated = 0;
    public int $unchanged = 0;
    public int $skipped = 0;
    public int $withoutPoint = 0;

    /** @var list<string> */
    public array $problems = [];

    /** @var list<string> */
    public array $notes = [];

    public function text(): string
    {
        $lines = [
            sprintf('Neu: %d, geändert: %d, unverändert: %d, übersprungen: %d', $this->created, $this->updated, $this->unchanged, $this->skipped),
        ];
        if ($this->withoutPoint > 0) {
            $lines[] = sprintf('Ohne Koordinaten: %d. Die Aufgabe „geocode-hosts“ ermittelt sie aus der Adresse, etwa eine pro Sekunde.', $this->withoutPoint);
        }
        foreach (['Hinweise' => $this->notes, 'Übersprungene oder unvollständige Zeilen' => $this->problems] as $title => $list) {
            if ($list !== []) {
                $lines[] = '';
                $lines[] = $title . ':';
                array_push($lines, ...array_slice($list, 0, 300));
                if (count($list) > 300) {
                    $lines[] = sprintf('… und %d weitere.', count($list) - 300);
                }
            }
        }

        return implode("\n", $lines);
    }
}
