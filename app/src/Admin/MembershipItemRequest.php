<?php

declare(strict_types=1);

namespace App\Admin;

use App\Billing\Due;
use App\Billing\DueService;
use App\Billing\SepaExporter;
use App\Billing\SepaRun;
use App\Directory\Edition;
use App\Directory\EditionBuilder;
use App\Directory\Geocoder;
use App\Import\ImportRun;
use App\Mail\MembershipMailer;
use App\Membership\ChangeRequest;
use App\Membership\Host;
use App\Membership\HostStatus;
use App\Membership\MembershipService;
use App\Membership\Resignation;
use LogicException;
use Psr\Log\LoggerInterface;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FormAction;
use SilverStripe\Forms\GridField\GridFieldDetailForm_ItemRequest;
use SilverStripe\Forms\LiteralField;
use SilverStripe\ORM\DataObject;
use Throwable;

/** Detail form with the operator's actions. The services do the work; their messages appear in the form. */
class MembershipItemRequest extends GridFieldDetailForm_ItemRequest
{
    private static $allowed_actions = ['edit', 'view', 'ItemEditForm', 'xml'];

    /** @return array<string,string> action => button */
    private function actionsFor(DataObject $record): array
    {
        return match (true) {
            !$record->isInDB() => [],
            $record instanceof Host => match ($record->getStatusEnum()) {
                HostStatus::Unconfirmed, HostStatus::Pending => ['doApprove' => 'Freigeben', 'doReject' => 'Ablehnen und löschen', 'doLocate' => 'Punkt aus Adresse setzen'],
                HostStatus::Active => ['doInvite' => 'Zugangslink senden', 'doLocate' => 'Punkt aus Adresse setzen', 'doSuspend' => 'Sperren'],
                HostStatus::Suspended => ['doUnsuspend' => 'Sperre aufheben'],
                HostStatus::Left => [],
            },
            $record instanceof ChangeRequest && $record->Status === ChangeRequest::OPEN => ['doApplyChange' => 'Änderungen übernehmen', 'doRejectChange' => 'Ablehnen'],
            $record instanceof Resignation && $record->Status === Resignation::OPEN => ['doResign' => 'Austritt bestätigen'],
            $record instanceof Due => array_filter([
                'doPaid' => $record->Status !== Due::PAID && $record->Status !== Due::CANCELLED ? 'Bezahlt' : '',
                'doReturned' => (int) $record->SepaRunID > 0 && in_array($record->Status, [Due::COLLECTING, Due::PAID], true) ? 'Rücklastschrift' : '',
                'doWaive' => $record->isUnpaid() ? 'Beitrag erlassen' : '',
            ]),
            $record instanceof SepaRun && $record->isDraft() => ['doBuildDebit' => 'Lastschriftdatei erstellen'],
            $record instanceof SepaRun && !$record->BookedOn => ['doBooked' => 'Von der Bank gebucht'],
            $record instanceof Edition => ['doBuildEdition' => $record->BuiltAt ? 'Dateien neu erstellen' : 'Dateien erstellen'] + ($record->BuiltAt ? ['doAnnounce' => 'Mitglieder per E-Mail informieren'] : []),
            $record instanceof ImportRun && !$record->ImportedAt => ['doCheckImport' => 'Datei prüfen', 'doImport' => 'Importieren'],
            default => [],
        };
    }

    public function ItemEditForm()
    {
        $form = parent::ItemEditForm();
        if (!$form instanceof Form || !$this->record?->isInDB()) {
            return $form;
        }
        $fields = $form->Fields();
        if ($this->record instanceof Resignation) {
            $this->resignationFields($fields, $this->record);
        }
        if ($this->record instanceof SepaRun && !$this->record->isDraft()) {
            $fields->push(LiteralField::create('XmlLink', sprintf(
                '<p><a class="btn btn-primary font-icon-down-circled" href="%s" target="_blank" rel="noopener">Datei für die Bank herunterladen (XML)</a></p>',
                htmlspecialchars($this->Link('xml')),
            )));
        }
        $fields->setForm($form);

        return $form;
    }

    private function resignationFields(FieldList $fields, Resignation $resignation): void
    {
        if ($resignation->Status !== Resignation::OPEN) {
            return;
        }
        $fields->removeByName(['Status', 'HostID']);
        $matches = [];
        foreach (Host::get()->filterAny(['Number' => (int) $resignation->Number, 'EmailPrivate' => mb_strtolower((string) $resignation->Email), 'ID' => (int) $resignation->HostID])->limit(20) as $host) {
            $matches[$host->ID] = $host->getTitle() . ', ' . $host->PostalCode . ' ' . $host->City;
        }
        $main = $fields->fieldByName('Root.Main') ?? $fields;
        $main->push(DropdownField::create('HostID', 'Mitglied', $matches, $resignation->HostID)->setEmptyString($matches === [] ? 'Kein passendes Mitglied gefunden' : 'Bitte wählen'));
        $main->push(DateField::create('OpLeavesOn', 'Austritt gilt ab', Host::today())->setDescription('Bis dahin bleibt der Eintrag sichtbar. Danach werden Konto, Kontaktdaten und Bankdaten gelöscht; Name, Anschrift und Beiträge bleiben für die Buchhaltung.'));
    }

    protected function getFormActions()
    {
        $actions = parent::getFormActions();
        if ($this->record instanceof DataObject && $this->record->canView()) {
            $first = true;
            foreach ($this->actionsFor($this->record) as $name => $title) {
                $actions->push(FormAction::create($name, $title)->setValidationExempt(true)->setUseButtonTag(true)
                    ->addExtraClass($first ? 'btn-outline-primary' : 'btn-outline-secondary'));
                $first = false;
            }
        }

        return $actions;
    }

    /** The file is stored encrypted and only leaves through this link. */
    public function xml(HTTPRequest $request): HTTPResponse
    {
        if (!$this->record instanceof SepaRun || $this->record->isDraft() || !$this->record->canView()) {
            return $this->httpError(404);
        }

        return HTTPRequest::send_file(SepaExporter::create()->xml($this->record), 'dachgeber-lastschrift-' . $this->record->ID . '.xml', 'application/xml');
    }

    public function doApprove(array $data, Form $form)
    {
        return $this->perform($form, static function (Host $host): string {
            MembershipService::create()->approve($host);

            return sprintf('Freigegeben. DG-Nummer %d, die Willkommensmail ist unterwegs.', $host->Number);
        });
    }

    public function doReject(array $data, Form $form)
    {
        try {
            MembershipService::create()->reject($this->fresh());
        } catch (LogicException $e) {
            $form->sessionMessage($e->getMessage(), 'bad');

            return $this->redirectAfterSave(false);
        }

        return $this->getToplevelController()->redirect($this->getBackLink());
    }

    public function doInvite(array $data, Form $form)
    {
        return $this->perform($form, static function (Host $host): string {
            if (!MembershipMailer::create()->access($host)) {
                throw new LogicException('Die E-Mail ging nicht raus. Bitte prüfen Sie die E-Mail-Adresse und ob sie schon zu einem anderen Konto gehört.');
            }

            return 'Der Link zum Festlegen des Passworts ist unterwegs.';
        });
    }

    public function doLocate(array $data, Form $form)
    {
        return $this->perform($form, static function (Host $host): string {
            $point = Injector::inst()->get(Geocoder::class)->locate((string) $host->Street, (string) $host->PostalCode, (string) $host->City, (string) $host->Country);
            if ($point === null) {
                throw new LogicException('Zu dieser Adresse wurde kein Punkt gefunden. Bitte tragen Sie Breite und Länge von Hand ein.');
            }
            $host->Latitude = $point['lat'];
            $host->Longitude = $point['lon'];
            $host->write();

            return sprintf('Punkt gesetzt: %s, %s.', $point['lat'], $point['lon']);
        });
    }

    public function doSuspend(array $data, Form $form)
    {
        return $this->perform($form, static function (Host $host): string {
            MembershipService::create()->suspend($host, true);

            return 'Gesperrt. Der Eintrag ist nicht mehr sichtbar, der Zugang zu den Adressen ist zu.';
        });
    }

    public function doUnsuspend(array $data, Form $form)
    {
        return $this->perform($form, static function (Host $host): string {
            MembershipService::create()->suspend($host, false);

            return 'Sperre aufgehoben.';
        });
    }

    public function doApplyChange(array $data, Form $form)
    {
        return $this->perform($form, static function (ChangeRequest $change): string {
            MembershipService::create()->applyChange($change);

            return 'Änderungen übernommen.';
        });
    }

    public function doRejectChange(array $data, Form $form)
    {
        return $this->perform($form, static function (ChangeRequest $change): string {
            MembershipService::create()->rejectChange($change);

            return 'Abgelehnt. Das Mitglied bekommt eine E-Mail.';
        });
    }

    public function doResign(array $data, Form $form)
    {
        return $this->perform($form, static function (Resignation $resignation) use ($data): string {
            $resignation->HostID = (int) ($data['HostID'] ?? 0);
            $host = MembershipService::create()->resign($resignation, (string) ($data['OpLeavesOn'] ?? ''));

            return sprintf('Austritt von %s zum %s bestätigt.', $host->getFullName(), $host->dbObject('LeavesOn')->Format('dd.MM.y'));
        });
    }

    public function doPaid(array $data, Form $form)
    {
        return $this->perform($form, static function (Due $due): string {
            DueService::create()->markPaid($due);

            return 'Als bezahlt vermerkt.';
        });
    }

    public function doReturned(array $data, Form $form)
    {
        return $this->perform($form, static function (Due $due): string {
            DueService::create()->markReturned($due);

            return 'Als Rücklastschrift vermerkt. Der Beitrag ist wieder offen, kommt aber in keine neue Lastschriftdatei.';
        });
    }

    public function doWaive(array $data, Form $form)
    {
        return $this->perform($form, static function (Due $due): string {
            DueService::create()->waive($due);

            return 'Beitrag erlassen.';
        });
    }

    public function doBuildDebit(array $data, Form $form)
    {
        return $this->perform($form, static function (SepaRun $run): string {
            SepaExporter::create()->build($run);

            return sprintf('Datei mit %d Lastschriften über %s erstellt. Die Ankündigungen gehen mit der Aufgabe „send-mails“ raus.', $run->Transfers, $run->getTotal());
        });
    }

    public function doBooked(array $data, Form $form)
    {
        return $this->perform($form, static fn (SepaRun $run): string => sprintf('%d Beiträge als bezahlt vermerkt.', SepaExporter::create()->markBooked($run)));
    }

    public function doBuildEdition(array $data, Form $form)
    {
        return $this->perform($form, static fn (Edition $edition): string => sprintf('Ausgabe mit %d Einträgen erstellt.', EditionBuilder::create()->build($edition)->Entries));
    }

    public function doAnnounce(array $data, Form $form)
    {
        return $this->perform($form, static fn (Edition $edition): string => sprintf('%d E-Mails stehen bereit und gehen mit der Aufgabe „send-mails“ raus.', EditionBuilder::create()->announce($edition)));
    }

    public function doCheckImport(array $data, Form $form)
    {
        return $this->perform($form, static function (ImportRun $run): string {
            $run->runImport(true);

            return 'Datei geprüft. Das Ergebnis steht unten, gespeichert ist noch nichts.';
        });
    }

    public function doImport(array $data, Form $form)
    {
        return $this->perform($form, static function (ImportRun $run): string {
            $report = $run->runImport(false);

            return sprintf('%d neue und %d geänderte Mitglieder importiert. Die CSV-Datei ist gelöscht.', $report->created, $report->updated);
        });
    }

    private function fresh(): DataObject
    {
        $record = $this->record;
        $current = $record?->isInDB() ? DataObject::get($record::class)->byID($record->ID) : null;
        if ($current === null || !$current->canView()) {
            $this->httpError(403);
        }

        return $current;
    }

    private function perform(Form $form, callable $action)
    {
        $record = $this->fresh();
        try {
            $form->sessionMessage($action($record), 'good');
        } catch (LogicException $e) {
            $form->sessionMessage($e->getMessage(), 'bad');
        } catch (Throwable $e) {
            Injector::inst()->get(LoggerInterface::class)->error('CMS-Aktion fehlgeschlagen: ' . $e->getMessage(), ['exception' => $e]);
            $form->sessionMessage('Das hat nicht geklappt: ' . $e->getMessage(), 'bad');
        }
        $this->record = DataObject::get($record::class)->byID($record->ID) ?? $record;
        // Approved applications leave the list „Neue Anmeldungen“: go on in „Mitglieder“, the message comes along in the session.
        if ($this->record instanceof Host && !$this->gridField->getList()->filter('ID', $this->record->ID)->exists()) {
            return $this->getToplevelController()->redirect(Controller::join_links(
                MembershipAdmin::singleton()->Link('mitglieder'), 'EditForm/field/mitglieder/item', $this->record->ID, 'edit',
            ));
        }

        return $this->redirectAfterSave(false);
    }
}
