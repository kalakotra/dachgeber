<?php

declare(strict_types=1);

namespace App\Tests;

use App\Membership\Host;
use SilverStripe\Dev\TestOnly;
use SilverStripe\SiteConfig\SiteConfig;

/** Builders for the tests. All persons and accounts are invented (test IBANs). */
final class Support implements TestOnly
{
    public const IBAN = 'DE89370400440532013000';
    public const IBAN_2 = 'AT611904300234573201';

    /** @param array<string,mixed> $data */
    public static function host(array $data = []): Host
    {
        static $n = 0;
        $n++;
        $host = Host::create($data + [
            'Number' => 1000 + $n, 'Status' => 'active', 'FirstName' => 'Erika', 'Surname' => 'Beispiel' . $n, 'Street' => 'Musterstr. ' . $n, 'PostalCode' => '28199', 'City' => 'Bremen',
            'Country' => 'DE', 'EmailPrivate' => "host$n@example.org", 'Phone' => '0421 000' . $n, 'Latitude' => 53.07, 'Longitude' => 8.80, 'PlacesHouse' => 1,
            'ShowInPortal' => true, 'AccessFrom' => '2020-01-01',
        ]);
        $host->write();

        return $host;
    }

    public static function config(bool $sepa = true): SiteConfig
    {
        $config = SiteConfig::current_site_config();
        $config->update([
            'FeeStandardCents' => 1800, 'FeeAdfcCents' => 1200, 'FeeJoiningCents' => 300, 'CurrentFeeYear' => 2027, 'BankHolder' => 'Test DACHGEBER', 'BankIban' => 'DE02120300000000202051',
            'BankBic' => 'BYLADEM1001', 'SepaCreditorId' => $sepa ? 'DE98ZZZ09999999999' : '', 'ContactEmail' => 'kontakt@example.org', 'OperatorEmail' => 'operator@example.org',
        ]);
        $config->write();

        return $config;
    }
}
