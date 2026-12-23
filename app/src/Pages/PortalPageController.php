<?php

declare(strict_types=1);

namespace App\Pages;

use App\Admin\MembershipAdmin;
use App\Billing\FeeSchedule;
use App\Directory\Edition;
use App\Directory\HostSearch;
use App\Documents\PdfRenderer;
use App\Forms\HostFormView;
use App\Membership\ChangeRequest;
use App\Membership\Host;
use App\Membership\HostFeature;
use App\Membership\HostInput;
use App\Membership\HostStatus;
use App\Membership\MemberAccounts;
use App\Membership\MembershipService;
use App\Support\Cipher;
use App\Support\Iban;
use PageController;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Cache\RateLimiter;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Security\Permission;
use SilverStripe\Security\Security;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\Versioned\Versioned;

/** Login required for everything. Names and contact data only with directory access; each opened entry is counted. */
class PortalPageController extends PageController
{
    use HostFormView;

    private const SESSION_FLASH = 'DG_Portal.Flash';
    private const PER_PAGE = 25;

    /** Entries one member can open per hour. Enough for planning a tour, not for copying the directory. */
    private static int $details_per_hour = 120;

    private const FIELDS = [
        'Salutation', 'FirstName', 'Surname', 'Street', 'District', 'PostalCode', 'City', 'Region', 'Country', 'EmailPrivate', 'EmailPublic', 'Phone', 'Mobile',
        'PlacesHouse', 'PlacesGarden', 'Latitude', 'Longitude', 'Notes', 'AdfcNumber', 'AccountHolder', 'Iban', 'Bic',
    ];

    private const FILES = [
        'pdf' => ['Pdf', 'application/pdf'],
        'gpx' => ['Gpx', 'application/gpx+xml'],
        'kmz' => ['Kmz', 'application/vnd.google-earth.kmz'],
    ];

    private static array $allowed_actions = ['daten', 'ort', 'eintrag', 'punkt', 'downloads', 'datei', 'ausweis', 'beitrag'];

    private ?Host $host = null;

    private ?HostSearch $search = null;

    protected function init()
    {
        parent::init();
        HTTPCacheControlMiddleware::singleton()->disableCache();
        $member = Security::getCurrentUser();
        if ($member === null) {
            $back = Director::baseURL() . ltrim(Director::makeRelative($this->getRequest()->getURL(true)), '/');
            $this->redirect(Security::login_url() . '?BackURL=' . rawurlencode($back));

            return;
        }
        $this->host = MemberAccounts::hostOf($member);
    }

    // ------------------------------------------------------------------ map

    public function index(HTTPRequest $request)
    {
        if (!$this->getCanSeeDirectory()) {
            return ['Section' => 'locked'];
        }
        $selected = null;
        if ($request->getVar('eintrag') && is_scalar($request->getVar('eintrag'))) {
            $selected = $this->openEntry((int) $request->getVar('eintrag'));
            if ($selected === false) {
                return $this->tooMany();
            }
        }

        return ['Section' => 'map', 'Selected' => $selected ?: null];
    }

    /** All matching places for the map: no names, no addresses. */
    public function daten(HTTPRequest $request): HTTPResponse
    {
        $this->requireDirectory();
        $points = [];
        foreach ($this->getSearch()->results() as ['host' => $host]) {
            if ($host->hasLocation()) {
                $points[] = [(int) $host->ID, round((float) $host->Latitude, 5), round((float) $host->Longitude, 5), $host->getPlaceName() . ', ' . $host->getBeds()];
            }
        }

        return $this->getResponse()->addHeader('Content-Type', 'application/json')
            ->setBody(json_encode(['points' => $points, 'centre' => $this->getSearch()->centre()], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /** One entry with contact data, as a fragment for the map. */
    public function ort(HTTPRequest $request)
    {
        $this->requireDirectory();
        $host = $this->openEntry((int) $request->param('ID'));
        if ($host === false) {
            return $this->tooMany();
        }
        if ($host === null) {
            return $this->httpError(404);
        }

        return $host->renderWith('App/Pages/Includes/HostCard');
    }

    /** @return Host|null|false false when the hourly limit is reached */
    private function openEntry(int $id): Host|null|false
    {
        $host = Host::listed()->byID($id);
        if ($host === null) {
            return null;
        }
        $limiter = RateLimiter::create('dg-entry-' . Security::getCurrentUser()->ID, (int) static::config()->get('details_per_hour'), 60);
        if (!$limiter->canAccess()) {
            return false;
        }
        $limiter->hit();

        return $host;
    }

    private function tooMany(): HTTPResponse
    {
        return $this->getResponse()->setStatusCode(429)->addHeader('Content-Type', 'text/html; charset=utf-8')
            ->setBody('<p class="mb-0">Sie haben in der letzten Stunde sehr viele Einträge geöffnet. In einer Stunde geht es weiter. Alle Adressen stehen auch im PDF-Verzeichnis unter „Downloads und Ausweis“.</p>');
    }

    public function getSearch(): HostSearch
    {
        return $this->search ??= HostSearch::fromRequest($this->getRequest());
    }

    public function getSearchPlace(): string
    {
        return $this->getSearch()->place;
    }

    public function getPlaceUnknown(): bool
    {
        return $this->getSearch()->placeUnknown();
    }

    public function getRadiusOptions(): ArrayList
    {
        return ArrayList::create(array_map(
            fn (int $km): ArrayData => ArrayData::create(['Km' => $km, 'Selected' => $km === $this->getSearch()->radius]),
            HostSearch::RADII,
        ));
    }

    public function getGardenChecked(): bool
    {
        return $this->getSearch()->garden;
    }

    public function getFilterOptions(): ArrayList
    {
        return ArrayList::create(array_map(
            fn (string $code): ArrayData => ArrayData::create(['Code' => $code, 'Label' => HostFeature::label($code), 'Checked' => in_array($code, $this->getSearch()->features, true)]),
            HostFeature::FILTERS,
        ));
    }

    /** One page of results with the links around it. */
    public function getResults(): ArrayData
    {
        $rows = $this->getSearch()->results();
        $total = count($rows);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) (is_scalar($this->getRequest()->getVar('seite')) ? $this->getRequest()->getVar('seite') : 1)));
        $list = ArrayList::create();
        foreach (array_slice($rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE) as ['host' => $host, 'km' => $km]) {
            $list->push(ArrayData::create([
                'ID' => $host->ID, 'Place' => $host->getPlaceName(), 'Postal' => $host->PostalCode, 'Beds' => $host->getBeds(),
                'Km' => $km === null ? '' : ($km < 1 ? 'unter 1 km' : round($km) . ' km'),
                'Link' => $this->searchLink(['eintrag' => $host->ID, 'seite' => $page > 1 ? $page : null]) . '#ort',
                'Current' => (int) $this->getRequest()->getVar('eintrag') === (int) $host->ID,
            ]));
        }

        return ArrayData::create([
            'Total' => $total, 'Items' => $list, 'Page' => $page, 'Pages' => $pages, 'HasCentre' => $this->getSearch()->centre() !== null,
            'PrevLink' => $page > 1 ? $this->searchLink(['seite' => $page - 1]) : '', 'NextLink' => $page < $pages ? $this->searchLink(['seite' => $page + 1]) : '',
        ]);
    }

    public function getDataLink(): string
    {
        return $this->searchLink([], 'daten');
    }

    /** @param array<string,mixed> $extra */
    private function searchLink(array $extra, string $action = ''): string
    {
        $search = $this->getSearch();
        $query = http_build_query(array_filter([
            'ort' => $search->place, 'umkreis' => $search->place !== '' ? $search->radius : null, 'garten' => $search->garden ? 1 : null, 'f' => $search->features ?: null,
        ] + $extra));

        return $this->Link($action ?: null) . ($query === '' ? '' : '?' . $query);
    }

    public function getTileUrl(): string
    {
        return (string) SiteConfig::current_site_config()->MapTileUrl;
    }

    // ------------------------------------------------------------ own entry

    public function eintrag(HTTPRequest $request)
    {
        $host = $this->requireHost();
        if ($request->isPOST()) {
            $this->requireToken($request);
            if (($response = $this->submitEntry($request, $host)) !== null) {
                return $response;
            }
            $this->getResponse()->setStatusCode(422);
        } else {
            $open = $host->Changes()->filter('Status', ChangeRequest::OPEN)->first();
            $pending = $open?->getValues() ?? [];
            unset($pending['IbanEncrypted']);
            foreach ([...self::FIELDS, 'Features', 'Persons', 'IsAdfc', 'HostOnly', 'PaymentMethod'] as $name) {
                $this->formValues[$name] = $name === 'Iban' ? '' : ($pending[$name] ?? HostInput::current($host, $name));
            }
            $this->formValues['IsAdfc'] = $this->formValues['IsAdfc'] ? '1' : '0';
            $this->formValues['HostOnly'] = $this->formValues['HostOnly'] ? '1' : '0';
            $this->formValues['Message'] = (string) $open?->Message;
        }

        return ['Section' => 'entry', 'HasOpenChange' => $host->Changes()->filter('Status', ChangeRequest::OPEN)->exists()];
    }

    private function submitEntry(HTTPRequest $request, Host $host): ?HTTPResponse
    {
        [$values, $errors] = HostInput::read($request->postVars(), self::FIELDS);
        [$persons, $personError] = HostInput::readPersons($request->postVar('Persons'));
        if ($personError !== null) {
            $errors['Persons'] = $personError;
        }
        $values['Persons'] = $persons;
        $values['Features'] = HostFeature::clean((array) $request->postVar('Features'));
        $values['HostOnly'] = $this->input($request, 'HostOnly') === '1';
        $values['IsAdfc'] = !$values['HostOnly'] && $this->input($request, 'IsAdfc') === '1';
        foreach (['PlacesHouse', 'PlacesGarden'] as $name) {
            $values[$name] = $values[$name] === '' ? 0 : $values[$name];
        }
        if (!$values['IsAdfc']) {
            $values['AdfcNumber'] = '';
            unset($errors['AdfcNumber']);
        } elseif ($values['AdfcNumber'] === '') {
            $errors['AdfcNumber'] = 'Bitte geben Sie Ihre ADFC-Mitgliedsnummer an.';
        }
        $message = mb_substr($this->input($request, 'Message'), 0, 2000);

        $sepa = $this->input($request, 'PaymentMethod') === Host::SEPA && !$values['HostOnly'];
        $values['PaymentMethod'] = $sepa ? Host::SEPA : Host::TRANSFER;
        $iban = (string) $values['Iban'];
        if ($sepa && $iban === '' && !$host->hasMandate()) {
            $errors['Iban'] = 'Bitte geben Sie Ihre IBAN an.';
        }
        if ($sepa && $iban !== '') {
            if ($values['AccountHolder'] === '') {
                $errors['AccountHolder'] = 'Bitte geben Sie an, wem das Konto gehört.';
            }
            if (!$this->getSepaAvailable()) {
                $errors['Iban'] = 'Lastschrift ist zurzeit nicht möglich. Bitte wählen Sie Überweisung.';
            } elseif ($this->input($request, 'Mandate') !== '1') {
                $errors['Mandate'] = 'Für das neue Konto brauchen wir Ihre Zustimmung zum Mandat.';
            }
        }
        if ($errors !== []) {
            $this->formErrors = $errors;
            $this->formValues = ['IsAdfc' => $values['IsAdfc'] ? '1' : '0', 'HostOnly' => $values['HostOnly'] ? '1' : '0', 'Message' => $message] + $values;

            return null;
        }
        unset($values['Iban']);
        if ($sepa && $iban !== '' && Iban::isValid($iban)) {
            $values['IbanEncrypted'] = Cipher::encrypt($iban);
        } else {
            // Without a new account the bank data stays as it is.
            unset($values['AccountHolder'], $values['Bic']);
        }
        $change = MembershipService::create()->requestChange($host, $values, $message);

        return $this->redirectWith($change === null
            ? 'Es hat sich nichts geändert.'
            : 'Danke, Ihre Rückmeldung ist angekommen. Wir prüfen sie und schreiben Ihnen, sobald die Änderungen gelten.', $this->Link('eintrag'));
    }

    public function punkt(HTTPRequest $request): HTTPResponse
    {
        if (!$request->isPOST()) {
            return $this->httpError(405);
        }
        $this->requireHost();
        $this->requireToken($request);

        return RegistrationPageController::locate($request, $this->getResponse());
    }

    public function getSepaAvailable(): bool
    {
        return FeeSchedule::sepaAvailable();
    }

    public function getMessageValue(): string
    {
        return (string) ($this->formValues['Message'] ?? '');
    }

    // ------------------------------------------------------------ downloads

    public function downloads(HTTPRequest $request)
    {
        return ['Section' => 'downloads', 'Edition' => $this->getCanSeeDirectory() ? Edition::newest() : null];
    }

    public function datei(HTTPRequest $request): HTTPResponse
    {
        $this->requireDirectory();
        [$relation, $mime] = self::FILES[(string) $request->param('ID')] ?? [null, null];
        // The files are never published, so they only exist on the draft stage.
        [$name, $content] = Versioned::withVersionedMode(static function () use ($relation): array {
            Versioned::set_stage(Versioned::DRAFT);
            $file = $relation !== null ? Edition::newest()?->$relation() : null;

            return $file?->exists() ? [basename((string) $file->getFilename()), (string) $file->getString()] : ['', ''];
        });
        if ($content === '') {
            return $this->httpError(404);
        }

        return $this->download($content, $name, (string) $mime);
    }

    public function ausweis(HTTPRequest $request): HTTPResponse
    {
        $host = $this->requireHost();
        if (!$host->hasDirectoryAccess()) {
            return $this->httpError(403);
        }
        $year = (int) date('Y', strtotime(Host::today()));
        $pdf = PdfRenderer::create()->render('App/Documents/MemberCard', [
            'Host' => $host, 'Persons' => $host->Persons(), 'Year' => $year, 'Config' => SiteConfig::current_site_config(),
        ]);

        return $this->download($pdf, sprintf('dachgeber-ausweis-%d-%d.pdf', $host->Number, $year), 'application/pdf');
    }

    private function download(string $content, string $name, string $mime): HTTPResponse
    {
        return HTTPRequest::send_file($content, $name, $mime);
    }

    // ----------------------------------------------------------------- fees

    public function beitrag(HTTPRequest $request)
    {
        $host = $this->requireHost();

        return ['Section' => 'fees', 'Dues' => $host->Dues(), 'HasUnpaid' => $host->Dues()->filter('Status', ['open', 'returned'])->exists()];
    }

    // --------------------------------------------------------------- shared

    public function getHost(): ?Host
    {
        return $this->host;
    }

    public function getCanSeeDirectory(): bool
    {
        return ($this->host?->hasDirectoryAccess() ?? false) || $this->isOperator();
    }

    public function getIsSuspended(): bool
    {
        return $this->host?->getStatusEnum() === HostStatus::Suspended;
    }

    private function isOperator(): bool
    {
        return (bool) Permission::check('CMS_ACCESS_' . MembershipAdmin::class);
    }

    public function getFlash(): ?ArrayData
    {
        $session = $this->getRequest()->getSession();
        $text = $session->get(self::SESSION_FLASH);
        $session->clear(self::SESSION_FLASH);

        return is_string($text) ? ArrayData::create(['Message' => $text]) : null;
    }

    private function redirectWith(string $message, string $url): HTTPResponse
    {
        $this->getRequest()->getSession()->set(self::SESSION_FLASH, $message);

        return $this->redirect($url);
    }

    private function requireDirectory(): void
    {
        if (!$this->getCanSeeDirectory()) {
            $this->httpError(403, 'Diese Angaben sehen nur aktive Mitglieder.');
        }
    }

    private function requireHost(): Host
    {
        if ($this->host === null || !$this->host->isCurrent()) {
            $this->httpError(403, 'Zu diesem Konto gibt es keinen aktiven Eintrag.');
        }

        return $this->host;
    }
}
