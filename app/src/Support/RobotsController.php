<?php

declare(strict_types=1);

namespace App\Support;

use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;

/** Search engines only get the live site. */
class RobotsController extends Controller
{
    public function index(HTTPRequest $request): HTTPResponse
    {
        $body = Director::isLive()
            ? "User-agent: *\nDisallow: /admin\nDisallow: /Security\nDisallow: /mitglieder\n\nSitemap: " . Director::absoluteURL('sitemap.xml') . "\n"
            : "User-agent: *\nDisallow: /\n";

        return $this->getResponse()->addHeader('Content-Type', 'text/plain; charset=utf-8')->setBody($body);
    }
}
