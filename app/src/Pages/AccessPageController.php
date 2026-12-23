<?php

declare(strict_types=1);

namespace App\Pages;

use App\Forms\BotCheck;
use App\Forms\HostFormView;
use App\Mail\MembershipMailer;
use App\Membership\Host;
use PageController;
use SilverStripe\Control\HTTPRequest;

class AccessPageController extends PageController
{
    use HostFormView;

    private static array $allowed_actions = ['danke'];

    public function index(HTTPRequest $request)
    {
        if ($request->isPOST()) {
            $this->requireToken($request);
            $number = $this->input($request, 'Number');
            $email = mb_strtolower($this->input($request, 'Email'));
            $this->formValues = ['Number' => $number, 'Email' => $email];
            if (!preg_match('/^\d{1,5}$/', $number)) {
                $this->formErrors['Number'] = 'Die DG-Nummer hat höchstens fünf Ziffern. Sie steht auf Ihrem Mitgliedsausweis und im Verzeichnis.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->formErrors['Email'] = 'Bitte prüfen Sie die E-Mail-Adresse, zum Beispiel name@beispiel.de.';
            }
            if ($this->formErrors === [] && (BotCheck::failed($request, 'access') || !BotCheck::allowed($request, 'access', 5, 15))) {
                $this->formErrors['Form'] = 'Das waren zu viele Versuche in kurzer Zeit. Bitte warten Sie eine Viertelstunde.';
            }
            if ($this->formErrors === []) {
                $this->sendAccess((int) $number, $email);

                return $this->redirect($this->Link('danke'));
            }
            $this->getResponse()->setStatusCode(422);
        }
        BotCheck::shown($request, 'access');

        return [];
    }

    /** Same answer whether or not the data matched, so nobody can find out who is a member. */
    public function danke(HTTPRequest $request)
    {
        return ['View' => 'sent'];
    }

    public function getNumberValue(): string
    {
        return (string) ($this->formValues['Number'] ?? '');
    }

    public function getEmailValue(): string
    {
        return (string) ($this->formValues['Email'] ?? '');
    }

    private function sendAccess(int $number, string $email): void
    {
        $host = Host::get()->filter('Number', $number)->first();
        if ($host === null || !$host->isCurrent()) {
            return;
        }
        // The public address only counts while there is no private one.
        $known = mb_strtolower((string) ($host->EmailPrivate ?: $host->EmailPublic));
        if ($known !== '' && hash_equals($known, $email)) {
            MembershipMailer::create()->access($host);
        }
    }
}
