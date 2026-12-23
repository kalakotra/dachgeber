<?php

declare(strict_types=1);

namespace App\Directory;

interface Geocoder
{
    /** @return array{lat:float,lon:float}|null null when nothing was found or the service cannot be reached */
    public function locate(string $street, string $postalCode, string $city, string $country = 'DE'): ?array;
}
