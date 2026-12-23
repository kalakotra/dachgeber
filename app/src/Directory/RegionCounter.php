<?php

declare(strict_types=1);

namespace App\Directory;

use App\Membership\Host;
use Psr\SimpleCache\CacheInterface;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;

/**
 * Numbers for the public map. Every place is counted at the nearest of these cities and the circle sits on
 * the city, so the map never shows where a single member lives. Small numbers are not published.
 */
class RegionCounter
{
    use Injectable;

    /** Regions with fewer places are only part of the total. */
    public const MINIMUM = 5;

    /** Size of the outline drawing (ElementRegionMap.ss) and its Mercator projection. */
    private const SCALE = 3138.8944905743615;
    private const OFFSET_X = -292.34558514568084;
    private const OFFSET_Y = 3630.0847263904843;

    /** @var array<string,array{0:float,1:float}> lat, lon */
    private const CITIES = [
        'Flensburg' => [54.60, 9.35], 'Hamburg' => [53.55, 10.0], 'Emden' => [53.3, 7.45], 'Bremen' => [53.08, 8.85],
        'Rostock' => [53.95, 12.2], 'Berlin' => [52.52, 13.4], 'Hannover' => [52.37, 9.73], 'Münster' => [51.96, 7.63],
        'Magdeburg' => [52.13, 11.62], 'Köln' => [50.94, 6.96], 'Kassel' => [51.31, 9.5], 'Leipzig' => [51.34, 12.37],
        'Dresden' => [51.05, 13.74], 'Erfurt' => [50.98, 11.03], 'Frankfurt am Main' => [50.11, 8.68], 'Trier' => [49.6, 6.95],
        'Nürnberg' => [49.45, 11.08], 'Heidelberg' => [49.3, 8.6], 'Stuttgart' => [48.65, 9.3], 'Freiburg' => [47.95, 7.95],
        'Ulm' => [48.05, 10.1], 'München' => [48.14, 11.58], 'Regensburg' => [48.95, 12.4],
    ];

    /** @return array{total:int,abroad:int,regions:list<array{name:string,count:int,x:int,y:int,r:int}>} */
    public function summary(): array
    {
        $cache = Injector::inst()->get(CacheInterface::class . '.dgRegions');
        $known = $cache->get('summary');
        if (is_array($known)) {
            return $known;
        }
        $counts = array_fill_keys(array_keys(self::CITIES), 0);
        $total = Host::listed()->count();
        $abroad = Host::listed()->exclude('Country', 'DE')->count();
        $rows = Host::located(Host::listed())->filter('Country', 'DE')->dataQuery()->query()
            ->setSelect(['Lat' => '"DG_Host"."Latitude"', 'Lon' => '"DG_Host"."Longitude"'])->setOrderBy([])->execute();
        foreach ($rows as $row) {
            $best = null;
            $bestKm = INF;
            foreach (self::CITIES as $name => [$lat, $lon]) {
                $km = HostSearch::distance((float) $row['Lat'], (float) $row['Lon'], $lat, $lon);
                if ($km < $bestKm) {
                    [$best, $bestKm] = [$name, $km];
                }
            }
            $counts[$best]++;
        }
        $regions = [];
        foreach ($counts as $name => $count) {
            if ($count >= self::MINIMUM) {
                [$x, $y] = self::project(...self::CITIES[$name]);
                $regions[] = ['name' => $name, 'count' => $count, 'x' => $x, 'y' => $y, 'r' => (int) round(16 + min(18, sqrt($count) * 1.0))];
            }
        }
        $summary = ['total' => $total, 'abroad' => $abroad, 'regions' => $regions];
        $cache->set('summary', $summary, 3600);

        return $summary;
    }

    /** @return array{0:int,1:int} */
    public static function project(float $lat, float $lon): array
    {
        return [
            (int) round(self::SCALE * deg2rad($lon) + self::OFFSET_X),
            (int) round(self::OFFSET_Y - self::SCALE * log(tan(M_PI / 4 + deg2rad($lat) / 2))),
        ];
    }

    public static function flushCounts(): void
    {
        Injector::inst()->get(CacheInterface::class . '.dgRegions')->clear();
    }
}
