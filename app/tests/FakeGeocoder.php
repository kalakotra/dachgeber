<?php

declare(strict_types=1);

namespace App\Tests;

use App\Directory\Geocoder;
use SilverStripe\Dev\TestOnly;

final class FakeGeocoder implements Geocoder, TestOnly
{
    public static int $calls = 0;

    public function locate(string $street, string $postalCode, string $city, string $country = 'DE'): ?array
    {
        self::$calls++;

        return $city === 'Nirgendwo' ? null : ['lat' => 53.0793, 'lon' => 8.8017];
    }
}
