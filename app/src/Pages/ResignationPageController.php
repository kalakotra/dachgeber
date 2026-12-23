<?php

declare(strict_types=1);

namespace App\Pages;

use App\Forms\BotCheck;
use App\Forms\HostFormView;
use App\Mail\MembershipMailer;
use App\Membership\Host;
use App\Membership\MemberAccounts;
use App\Membership\Resignation;
use PageController;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Security\Security;

class ResignationPageController extends PageController
{
    use HostFormView;

    private static array $allowed_actions = ['danke'];

    public function index(HTTPRequest $request)
    {
        $own = MemberAccounts::hostOf(Security::getCurrentUser());
        $this->formValues = $own === null ? [] : ['Number' => (string) $own->Number, 'Name' => $own->getFullName(), 'Email' => (string) $own->EmailPrivate];
        if ($request->isPOST()) {
            $this->requireToken($request);
            $clean = static fn (string $v): string => (string) preg_replace('/[^\P{C}\n]/u', '', $v);
            $this->formValues = [
                'Number' => $this->input($request, 'Number'), 'Name' => $clean($this->input($request, 'Name')),
                'Email' => mb_strtolower($this->input($request, 'Email')), 'Message' => $clean($this->input($request, 'Message')),
            ];
            $v = $this->formValues;
            if (!preg_match('/^\d{1,5}$/', $v['Number'])) {
                $this->formErrors['Number'] = 'Die DG-Nummer hat höchstens fünf Ziffern. Sie steht auf Ihrem Mitgliedsausweis und im Verzeichnis.';
            }
            if ($v['Name'] === '' || mb_strlen($v['Name']) > 160) {
                $this->formErrors['Name'] = 'Bitte geben Sie Ihren Vor- und Nachnamen an.';
            }
            if (!filter_var($v['Email'], FILTER_VALIDATE_EMAIL)) {
                $this->formErrors['Email'] = 'Bitte prüfen Sie die E-Mail-Adresse. An sie geht die Bestätigung.';
            }
            if (mb_strlen($v['Message']) > 2000) {
                $this->formErrors['Message'] = 'Die Nachricht darf höchstens 2000 Zeichen haben.';
            }
            if ($this->formErrors === [] && (BotCheck::failed($request, 'resignation') || !BotCheck::allowed($request, 'resignation', 5, 60))) {
                $this->formErrors['Form'] = 'Bitte warten Sie einen Moment und senden Sie das Formular noch einmal ab.';
            }
            if ($this->formErrors === []) {
                $host = Host::get()->filter(['Number' => (int) $v['Number'], 'Surname:PartialMatch' => (string) preg_replace('/^.*\s/u', '', $v['Name'])])->first();
                $resignation = Resignation::create(['Number' => (int) $v['Number'], 'Name' => $v['Name'], 'Email' => $v['Email'], 'Message' => $v['Message'], 'HostID' => $host?->ID ?? 0]);
                $resignation->write();
                MembershipMailer::create()->resignationReceived($resignation);

                return $this->redirect($this->Link('danke'));
            }
            $this->getResponse()->setStatusCode(422);
        }
        BotCheck::shown($request, 'resignation');

        return [];
    }

    public function danke(HTTPRequest $request)
    {
        return ['View' => 'sent'];
    }

    public function Value(string $name): string
    {
        return (string) ($this->formValues[$name] ?? '');
    }
}
