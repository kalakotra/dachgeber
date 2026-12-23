<?php

declare(strict_types=1);

namespace App\Directory;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use SilverStripe\Control\Director;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\SiteConfig\SiteConfig;
use Throwable;

/**
 * Address → point with Nominatim (OpenStreetMap). The public service allows one request per second, wants
 * a caller it can identify, and results have to be cached. Only the address is sent, never the name.
 */
class NominatimGeocoder implements Geocoder
{
    use Configurable;
    use Injectable;

    private static string $endpoint = 'https://nominatim.openstreetmap.org/search';

    private const LAST_CALL = 'last_call';

    public function __construct(private ?ClientInterface $client = null)
    {
    }

    public function locate(string $street, string $postalCode, string $city, string $country = 'DE'): ?array
    {
        $query = array_filter([
            'street' => trim($street),
            'postalcode' => trim($postalCode),
            'city' => trim($city),
            'countrycodes' => strtolower($country),
        ]);
        if (!isset($query['postalcode']) && !isset($query['city'])) {
            return null;
        }
        $cache = Injector::inst()->get(CacheInterface::class . '.dgGeo');
        $key = md5(json_encode($query, JSON_THROW_ON_ERROR));
        $known = $cache->get($key);
        if (is_array($known)) {
            return $known ?: null;
        }
        try {
            $wait = 1.05 - (microtime(true) - (float) $cache->get(self::LAST_CALL, 0));
            if ($wait > 0 && $wait <= 1.05) {
                usleep((int) ($wait * 1_000_000));
            }
            $cache->set(self::LAST_CALL, microtime(true), 10);
            $contact = SiteConfig::current_site_config()->ContactEmail ?: 'admin@' . Director::host();
            $response = ($this->client ??= new Client())->request('GET', (string) static::config()->get('endpoint'), [
                'query' => $query + ['format' => 'jsonv2', 'limit' => 1],
                'headers' => ['User-Agent' => 'DACHGEBER/1.0 (' . $contact . ')', 'Accept-Language' => 'de'],
                'timeout' => 6,
                'connect_timeout' => 3,
            ]);
            $rows = json_decode((string) $response->getBody(), true, 16, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            Injector::inst()->get(LoggerInterface::class)->warning('Geocoding nicht möglich: ' . $e->getMessage());

            return null;
        }
        $hit = isset($rows[0]['lat'], $rows[0]['lon']) ? ['lat' => round((float) $rows[0]['lat'], 6), 'lon' => round((float) $rows[0]['lon'], 6)] : null;
        $cache->set($key, $hit ?? [], 60 * 60 * 24 * 30);

        return $hit;
    }
}
