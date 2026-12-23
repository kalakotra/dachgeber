<?php

declare(strict_types=1);

namespace App\Pages;

use App\Billing\FeeSchedule;
use App\Directory\Geocoder;
use App\Forms\BotCheck;
use App\Forms\HostFormView;
use App\Mail\MembershipMailer;
use App\Membership\Host;
use App\Membership\HostFeature;
use App\Membership\HostInput;
use App\Membership\HostStatus;
use App\Membership\MembershipService;
use PageController;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Middleware\HTTPCacheControlMiddleware;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\SiteConfig\SiteConfig;

/** One plain form, checked on the server. JavaScript only splits it into steps and adds up the fee. */
class RegistrationPageController extends PageController
{
    use HostFormView;

    private const SESSION_SENT = 'DG_Registration.Sent';

    private const FIELDS = [
        'Salutation', 'FirstName', 'Surname', 'Street', 'District', 'PostalCode', 'City', 'Region', 'Country', 'EmailPrivate', 'EmailPublic', 'Phone', 'Mobile',
        'PlacesHouse', 'PlacesGarden', 'Latitude', 'Longitude', 'Notes', 'AdfcNumber', 'AccountHolder', 'Iban', 'Bic',
    ];

    /** Field → step, so the script can open the step with the first error. */
    public const STEPS = [
        1 => ['HostOnly', 'IsAdfc', 'AdfcNumber', 'StartsNow'],
        3 => ['PlacesHouse', 'PlacesGarden', 'Latitude', 'Longitude', 'Notes', 'Features'],
        4 => ['PaymentMethod', 'AccountHolder', 'Iban', 'Bic', 'Mandate'],
        5 => ['ConsentRules', 'ConsentData', 'Form'],
    ];

    private static array $allowed_actions = ['danke', 'bestaetigen', 'punkt'];

    protected function init()
    {
        parent::init();
        HTTPCacheControlMiddleware::singleton()->disableCache();
    }

    public function index(HTTPRequest $request)
    {
        $this->formValues = ['HostOnly' => '0', 'IsAdfc' => '0', 'StartsNow' => '0', 'Country' => 'DE', 'PaymentMethod' => $this->getSepaAvailable() ? Host::SEPA : Host::TRANSFER];
        if ($request->isPOST()) {
            $this->requireToken($request);
            if (($response = $this->submit($request)) !== null) {
                return $response;
            }
            $this->getResponse()->setStatusCode(422);
        }
        BotCheck::shown($request, 'registration');

        return [];
    }

    private function submit(HTTPRequest $request): ?HTTPResponse
    {
        [$values, $errors] = HostInput::read($request->postVars(), self::FIELDS);
        [$persons, $personError] = HostInput::readPersons($request->postVar('Persons'));
        if ($personError !== null) {
            $errors['Persons'] = $personError;
        }
        foreach (['HostOnly', 'IsAdfc', 'StartsNow'] as $name) {
            $values[$name] = $this->input($request, $name) === '1' ? '1' : '0';
        }
        $values['Features'] = HostFeature::clean((array) $request->postVar('Features'));
        $values['PaymentMethod'] = $this->input($request, 'PaymentMethod') === Host::SEPA && $this->getSepaAvailable() ? Host::SEPA : Host::TRANSFER;
        $hostOnly = $values['HostOnly'] === '1';

        // Only what belongs to the chosen kind of membership is checked and kept.
        if ($hostOnly || $values['IsAdfc'] !== '1') {
            $values['AdfcNumber'] = '';
            unset($errors['AdfcNumber']);
        } elseif ($values['AdfcNumber'] === '') {
            $errors['AdfcNumber'] = 'Bitte geben Sie Ihre ADFC-Mitgliedsnummer an. Ohne sie gilt der Beitrag ohne ADFC-Mitgliedschaft.';
        }
        if ($hostOnly) {
            $values = ['IsAdfc' => '0', 'StartsNow' => '0', 'PaymentMethod' => Host::TRANSFER] + $values;
            $persons = [];
            unset($errors['Persons']);
        }
        if ($values['PaymentMethod'] === Host::SEPA) {
            foreach (['AccountHolder' => 'Bitte geben Sie an, wem das Konto gehört.', 'Iban' => 'Bitte geben Sie Ihre IBAN an.'] as $name => $message) {
                if ($values[$name] === '') {
                    $errors[$name] = $message;
                }
            }
            if ($this->input($request, 'Mandate') !== '1') {
                $errors['Mandate'] = 'Für die Lastschrift brauchen wir Ihre Zustimmung zum Mandat.';
            }
        } else {
            unset($errors['AccountHolder'], $errors['Iban'], $errors['Bic']);
            $values['AccountHolder'] = $values['Iban'] = $values['Bic'] = '';
        }
        foreach (['ConsentRules' => 'Bitte bestätigen Sie, dass Sie Gäste aufnehmen und die Regeln beachten.', 'ConsentData' => 'Ohne diese Einwilligung können wir Sie nicht in das Verzeichnis aufnehmen.'] as $name => $message) {
            if ($this->input($request, $name) !== '1') {
                $errors[$name] = $message;
            }
        }
        if ($errors === [] && BotCheck::failed($request, 'registration', 8)) {
            $errors['Form'] = 'Das ging sehr schnell. Bitte warten Sie ein paar Sekunden und senden Sie die Anmeldung noch einmal ab.';
        }
        if ($errors === [] && !BotCheck::allowed($request, 'registration', 5, 60)) {
            $errors['Form'] = 'Von Ihrem Anschluss kamen gerade mehrere Anmeldungen. Bitte versuchen Sie es in einer Stunde noch einmal.';
        }
        if ($errors !== []) {
            $this->formValues = ['Persons' => $persons, 'ConsentRules' => $this->input($request, 'ConsentRules'), 'ConsentData' => $this->input($request, 'ConsentData')] + $values;
            $this->formErrors = $errors;

            return null;
        }

        $config = SiteConfig::current_site_config();
        $consent = strip_tags($config->getConsentHtml('ConsentRules')) . "\n\n" . strip_tags($config->getConsentHtml('ConsentData'));
        [$host, $token] = MembershipService::create()->apply($values, $persons, $consent);
        $sent = MembershipMailer::create()->confirmAddress($host, $this->AbsoluteLink('bestaetigen') . '/' . $host->ID . '/' . $token);
        $request->getSession()->set(self::SESSION_SENT, ['Email' => $host->EmailPrivate, 'Sent' => $sent]);

        return $this->redirect($this->Link('danke'));
    }

    public function danke(HTTPRequest $request)
    {
        $sent = $request->getSession()->get(self::SESSION_SENT);
        if (!is_array($sent)) {
            return $this->redirect($this->Link());
        }

        return ['View' => 'sent', 'Email' => $sent['Email'], 'MailFailed' => !$sent['Sent']];
    }

    /** The link in the mail only shows a button: mail scanners that open links must not confirm. */
    public function bestaetigen(HTTPRequest $request)
    {
        $token = (string) $request->param('OtherID');
        $host = MembershipService::create()->findByToken((int) $request->param('ID'), $token);
        if ($host === null) {
            $this->getResponse()->setStatusCode(404);

            return ['View' => 'invalid'];
        }
        if ($request->isPOST()) {
            $this->requireToken($request);
            MembershipService::create()->confirm($host);

            return $this->redirect($request->getURL());
        }

        return [
            'View' => $host->getStatusEnum() === HostStatus::Unconfirmed ? 'confirm' : 'confirmed',
            'ConfirmLink' => $this->Link('bestaetigen') . '/' . $host->ID . '/' . $token,
            'Email' => $host->EmailPrivate,
        ];
    }

    /** Address → point for the small map in step 3. */
    public function punkt(HTTPRequest $request): HTTPResponse
    {
        if (!$request->isPOST()) {
            return $this->httpError(405);
        }
        $this->requireToken($request);

        return self::locate($request, $this->getResponse());
    }

    public static function locate(HTTPRequest $request, HTTPResponse $response): HTTPResponse
    {
        $response->addHeader('Content-Type', 'application/json');
        if (!BotCheck::allowed($request, 'geocode', 20, 60)) {
            return $response->setStatusCode(429)->setBody('{"error":"limit"}');
        }
        $text = static fn (string $n): string => is_string($request->postVar($n)) ? mb_substr(trim($request->postVar($n)), 0, 160) : '';
        $point = Injector::inst()->get(Geocoder::class)->locate($text('Street'), $text('PostalCode'), $text('City'), $text('Country') ?: 'DE')
            ?? Injector::inst()->get(Geocoder::class)->locate('', $text('PostalCode'), $text('City'), $text('Country') ?: 'DE');

        return $response->setBody(json_encode($point ?? ['error' => 'unknown'], JSON_THROW_ON_ERROR));
    }

    public function getFees(): FeeSchedule
    {
        return FeeSchedule::current();
    }

    public function getFeeYear(): int
    {
        return FeeSchedule::current()->currentYear;
    }

    public function getNextFeeYear(): int
    {
        return FeeSchedule::current()->currentYear + 1;
    }

    public function getFeeJson(): string
    {
        $fees = FeeSchedule::current();

        return json_encode(['standard' => $fees->standardCents, 'adfc' => $fees->adfcCents, 'joining' => $fees->joiningCents, 'year' => $fees->currentYear], JSON_THROW_ON_ERROR);
    }

    public function getSepaAvailable(): bool
    {
        return FeeSchedule::sepaAvailable();
    }

    public function getFirstErrorStep(): int
    {
        $step = 5;
        foreach (array_keys($this->formErrors) as $name) {
            $of = 2;
            foreach (self::STEPS as $number => $names) {
                $of = in_array($name, $names, true) ? $number : $of;
            }
            $step = min($step, $of);
        }

        return $this->formErrors === [] ? 1 : $step;
    }
}
