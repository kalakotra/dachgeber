<?php

declare(strict_types=1);

namespace App\Support;

use SilverStripe\i18n\i18n;

final class Countries
{
    private const FIRST = ['DE', 'AT', 'CH'];

    /** @return array<string,string> ISO code => German name, neighbours first */
    public static function options(): array
    {
        static $options = null;
        if ($options === null) {
            $all = [];
            foreach (i18n::getData()->getCountries() as $code => $name) {
                $all[strtoupper((string) $code)] = \Locale::getDisplayRegion('-' . $code, 'de') ?: (string) $name;
            }
            $first = [];
            foreach (self::FIRST as $code) {
                $first[$code] = $all[$code] ?? $code;
                unset($all[$code]);
            }
            (new \Collator('de_DE'))->asort($all);
            $options = $first + $all;
        }

        return $options;
    }

    public static function name(?string $code): string
    {
        return self::options()[strtoupper((string) $code)] ?? (string) $code;
    }

    /** Accepts an ISO code, a German name or the old car plate codes ("D", "A"). */
    public static function code(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return 'DE';
        }
        $plates = ['D' => 'DE', 'A' => 'AT', 'F' => 'FR', 'I' => 'IT', 'B' => 'BE', 'L' => 'LU', 'E' => 'ES', 'S' => 'SE', 'N' => 'NO', 'P' => 'PT', 'H' => 'HU'];
        $upper = strtoupper($value);
        if (isset($plates[$upper])) {
            return $plates[$upper];
        }
        if (isset(self::options()[$upper])) {
            return $upper;
        }
        foreach (self::options() as $code => $name) {
            if (mb_strtolower($name) === mb_strtolower($value)) {
                return $code;
            }
        }

        return null;
    }
}
