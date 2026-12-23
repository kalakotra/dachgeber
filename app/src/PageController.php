<?php

declare(strict_types=1);

use App\Pages\PortalPage;
use App\Pages\RegistrationPage;
use SilverStripe\CMS\Controllers\ContentController;
use SilverStripe\Control\Director;
use SilverStripe\Core\Manifest\ModuleResourceLoader;
use SilverStripe\ORM\DataList;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;

class PageController extends ContentController
{
    /** The current URL with #main: with a <base> tag a bare fragment would lead to the site root. */
    public function getSkipLink(): string
    {
        $url = ltrim((string) $this->getRequest()->getURL(true), '/');

        return Director::baseURL() . (preg_replace('#^home(?=$|\?)#', '', $url) ?? $url) . '#main';
    }

    public function getFallbackOGImageURL(): string
    {
        return Director::absoluteURL(ModuleResourceLoader::singleton()->resolveURL('themes/dachgeber/images/og-default.jpg'));
    }

    public function getRegistrationLink(): ?string
    {
        return RegistrationPage::get()->first()?->Link();
    }

    public function getPortalLink(): ?string
    {
        return PortalPage::get()->first()?->Link();
    }

    public function getIsLoggedIn(): bool
    {
        return Security::getCurrentUser() !== null;
    }

    public function getLogoutLink(): string
    {
        return SecurityToken::inst()->addToUrl(Security::logout_url());
    }

    /** @return DataList<Page> */
    public function FooterPages(string $group): DataList
    {
        return Page::get()->filter('FooterGroup', $group)->sort('Sort');
    }
}
