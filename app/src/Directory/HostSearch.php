<?php

declare(strict_types=1);

namespace App\Directory;

use App\Membership\Host;
use App\Membership\HostFeature;
use App\Support\Countries;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\DataList;

/** Search in the member area: place, radius, equipment. Readable from the URL, so results can be bookmarked. */
class HostSearch
{
    use Injectable;

    public const RADII = [10, 20, 40, 80];
    private const EARTH_KM = 6371.0;

    public readonly string $place;
    public readonly int $radius;
    public readonly bool $garden;
    /** @var list<string> */
    public readonly array $features;

    /** @var array{lat:float,lon:float}|null|false false = not looked up yet */
    private array|null|false $centre = false;

    /** @param list<string> $features */
    public function __construct(string $place = '', int $radius = 20, bool $garden = false, array $features = [])
    {
        $this->place = mb_substr(trim($place), 0, 80);
        $this->radius = in_array($radius, self::RADII, true) ? $radius : 20;
        $this->garden = $garden;
        $this->features = array_values(array_intersect(HostFeature::FILTERS, $features));
    }

    public static function fromRequest(HTTPRequest $request): self
    {
        $place = $request->getVar('ort');
        $features = $request->getVar('f');

        return self::create(
            is_string($place) ? $place : '',
            (int) (is_scalar($request->getVar('umkreis')) ? $request->getVar('umkreis') : 20),
            (bool) $request->getVar('garten'),
            HostFeature::clean(is_array($features) ? $features : []),
        );
    }

    /** @return array{lat:float,lon:float}|null */
    public function centre(): ?array
    {
        if ($this->centre === false) {
            $this->centre = $this->place === '' ? null : $this->locatePlace();
        }

        return $this->centre;
    }

    public function placeUnknown(): bool
    {
        return $this->place !== '' && $this->centre() === null;
    }

    /** @return list<array{host:Host,km:?float}> nearest first */
    public function results(): array
    {
        if ($this->placeUnknown()) {
            return [];
        }
        $hosts = $this->filtered();
        $centre = $this->centre();
        if ($centre === null) {
            return array_map(static fn (Host $h): array => ['host' => $h, 'km' => null], $hosts->sort(['PostalCode' => 'ASC', 'ID' => 'ASC'])->toArray());
        }
        $lat = $this->radius / 111.0;
        $lon = $this->radius / (111.0 * max(0.1, cos(deg2rad($centre['lat']))));
        $rows = [];
        foreach (Host::located($hosts)->filter([
            'Latitude:GreaterThanOrEqual' => $centre['lat'] - $lat, 'Latitude:LessThanOrEqual' => $centre['lat'] + $lat,
            'Longitude:GreaterThanOrEqual' => $centre['lon'] - $lon, 'Longitude:LessThanOrEqual' => $centre['lon'] + $lon,
        ]) as $host) {
            $km = self::distance($centre['lat'], $centre['lon'], (float) $host->Latitude, (float) $host->Longitude);
            if ($km <= $this->radius) {
                $rows[] = ['host' => $host, 'km' => $km];
            }
        }
        usort($rows, static fn (array $a, array $b): int => $a['km'] <=> $b['km']);

        return $rows;
    }

    public static function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;

        return 2 * self::EARTH_KM * asin(min(1.0, sqrt($a)));
    }

    private function filtered(): DataList
    {
        $hosts = Host::listed();
        if ($this->garden) {
            $hosts = $hosts->filter('PlacesGarden:GreaterThan', 0);
        }
        foreach ($this->features as $code) {
            $hosts = $hosts->filter('Features:PartialMatch', '|' . $code . '|');
        }

        return $hosts;
    }

    /** Own entries know most places; the map service is only asked for the rest. */
    private function locatePlace(): ?array
    {
        $place = $this->place;
        $country = 'DE';
        if (preg_match('/^(.+),\s*([^,]+)$/u', $place, $m) && ($code = Countries::code($m[2])) !== null) {
            [$place, $country] = [trim($m[1]), $code];
        }
        $isCode = (bool) preg_match('/^\d{4,5}$/', $place);
        $known = Host::located(Host::listed())->filter('Country', $country)
            ->filter($isCode ? ['PostalCode' => $place] : ['City:nocase' => $place]);
        $count = $known->count();
        if ($count > 0) {
            return ['lat' => (float) $known->avg('Latitude'), 'lon' => (float) $known->avg('Longitude')];
        }

        return Injector::inst()->get(Geocoder::class)->locate('', $isCode ? $place : '', $isCode ? '' : $place, $country);
    }
}
