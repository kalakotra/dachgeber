<?php

declare(strict_types=1);

namespace App\Support;

final class Iban
{
    /** SEPA countries and their IBAN length. */
    private const LENGTHS = [
        'AD' => 24, 'AL' => 28, 'AT' => 20, 'BE' => 16, 'BG' => 22, 'CH' => 21, 'CY' => 28, 'CZ' => 24, 'DE' => 22,
        'DK' => 18, 'EE' => 20, 'ES' => 24, 'FI' => 18, 'FR' => 27, 'GB' => 22, 'GI' => 23, 'GR' => 27, 'HR' => 21,
        'HU' => 28, 'IE' => 22, 'IS' => 26, 'IT' => 27, 'LI' => 21, 'LT' => 20, 'LU' => 20, 'LV' => 21, 'MC' => 27,
        'MD' => 24, 'ME' => 22, 'MK' => 19, 'MT' => 31, 'NL' => 18, 'NO' => 15, 'PL' => 28, 'PT' => 25, 'RO' => 24,
        'RS' => 22, 'SE' => 24, 'SI' => 19, 'SK' => 24, 'SM' => 27, 'VA' => 22,
    ];

    public static function normalise(string $iban): string
    {
        return strtoupper((string) preg_replace('/[\s.\-]+/u', '', $iban));
    }

    public static function isValid(string $iban): bool
    {
        $iban = self::normalise($iban);
        if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]+$/', $iban) || strlen($iban) !== (self::LENGTHS[substr($iban, 0, 2)] ?? 0)) {
            return false;
        }
        $remainder = 0;
        foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $char) {
            $digits = ctype_digit($char) ? $char : (string) (ord($char) - 55);
            $remainder = (int) ($remainder . $digits) % 97;
        }

        return $remainder === 1;
    }

    public static function mask(string $iban): string
    {
        $iban = self::normalise($iban);

        return $iban === '' ? '' : substr($iban, 0, 2) . '… ' . substr($iban, -4);
    }
}
