<?php

declare(strict_types=1);

namespace App\Membership;

/** What a guest finds at a host. Codes are stored in Host.Features, the abbreviations are those of the PDF directory. */
final class HostFeature
{
    /** code => [label, abbreviations that mean it (the first one is printed)] */
    private const ALL = [
        'zimmer' => ['Eigenes Zimmer', ['eZ', 'GZi']],
        'dusche' => ['Dusche', ['Du']],
        'kueche' => ['Küche nutzbar', ['KB']],
        'waschmaschine' => ['Waschmaschine', ['WM']],
        'keller' => ['Fahrradkeller oder Garage', ['FK']],
        'werkzeug' => ['Werkzeug für Reparaturen', ['Rep', 'FHW']],
        'isomatte' => ['Isomatte vorhanden', ['Iso']],
        'schlafsack' => ['Schlafsack nötig', ['S']],
        'kurzfristig' => ['Kurzfristig möglich', ['akA', 'kA']],
        'kinder' => ['Kinder willkommen', ['KW!', 'KW']],
        'hunde' => ['Hunde willkommen', ['Hw']],
        'nichtraucher' => ['Nichtraucher', ['NR']],
        'rollstuhl' => ['Rollstuhlgerecht', ['Roll']],
        'ohnerad' => ['Auch ohne Fahrrad', ['aoF']],
    ];

    /** Offered as search filters in the member area. */
    public const FILTERS = ['dusche', 'kurzfristig', 'keller', 'kinder', 'hunde', 'nichtraucher', 'rollstuhl', 'ohnerad'];

    /** @return array<string,string> code => label */
    public static function options(): array
    {
        return array_map(static fn (array $f): string => $f[0], self::ALL);
    }

    public static function label(string $code): string
    {
        return self::ALL[$code][0] ?? '';
    }

    public static function abbreviation(string $code): string
    {
        return self::ALL[$code][1][0] ?? '';
    }

    public static function fromAbbreviation(string $token): ?string
    {
        foreach (self::ALL as $code => [, $abbreviations]) {
            if (in_array($token, $abbreviations, true)) {
                return $code;
            }
        }

        return null;
    }

    /**
     * @param iterable<mixed> $codes
     * @return list<string> known codes in catalogue order
     */
    public static function clean(iterable $codes): array
    {
        $given = [];
        foreach ($codes as $code) {
            if (is_string($code)) {
                $given[] = $code;
            }
        }

        return array_values(array_intersect(array_keys(self::ALL), $given));
    }

    /** Stored form with delimiters on both ends, so a LIKE '%|code|%' cannot match a part of a code. */
    public static function encode(array $codes): string
    {
        $codes = self::clean($codes);

        return $codes === [] ? '' : '|' . implode('|', $codes) . '|';
    }

    /** @return list<string> */
    public static function decode(?string $stored): array
    {
        return self::clean(explode('|', (string) $stored));
    }
}
