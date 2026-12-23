<?php

declare(strict_types=1);

namespace App\Forms;

use SilverStripe\Control\HTTPRequest;
use SilverStripe\Core\Cache\RateLimiter;
use SilverStripe\ORM\FieldType\DBDatetime;

/** Spam protection without third parties: hidden field, minimum time, limit per address. */
final class BotCheck
{
    private const SESSION = 'DG_Form.';

    public static function shown(HTTPRequest $request, string $form): void
    {
        if (!$request->getSession()->get(self::SESSION . $form)) {
            $request->getSession()->set(self::SESSION . $form, DBDatetime::now()->getTimestamp());
        }
    }

    public static function failed(HTTPRequest $request, string $form, int $minSeconds = 3): bool
    {
        $shown = (int) $request->getSession()->get(self::SESSION . $form);
        $trap = $request->postVar('Website');

        return $shown === 0 || DBDatetime::now()->getTimestamp() - $shown < $minSeconds || (is_string($trap) ? trim($trap) !== '' : $trap !== null);
    }

    /** Counts this try; false once the limit is used up. */
    public static function allowed(HTTPRequest $request, string $form, int $max, int $minutes): bool
    {
        $limiter = RateLimiter::create('dg-' . $form . '-' . hash('sha256', (string) $request->getIP()), $max, $minutes);
        if (!$limiter->canAccess()) {
            return false;
        }
        $limiter->hit();

        return true;
    }
}
