<?php

declare(strict_types=1);

namespace App\Import;

use App\Membership\OperatorOnly;
use LogicException;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\File;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;

/**
 * One CSV import in the CMS: upload, check, import. The file is deleted after the import because it holds
 * addresses and account numbers.
 *
 * @property bool $UpdateExisting
 * @property bool $ShowInPortal
 * @property string $Report
 * @property string $ImportedAt
 * @method File CsvFile()
 */
class ImportRun extends DataObject
{
    use OperatorOnly;

    private static string $table_name = 'DG_ImportRun';

    private static string $singular_name = 'Import';

    private static string $plural_name = 'Import';

    private static array $db = [
        'UpdateExisting' => 'Boolean',
        'ShowInPortal' => 'Boolean',
        'Report' => 'Text',
        'ImportedAt' => 'Datetime',
    ];

    private static array $has_one = ['CsvFile' => File::class];

    private static array $cascade_deletes = ['CsvFile'];

    private static string $default_sort = 'ID DESC';

    private static array $summary_fields = ['Created.Nice' => 'Angelegt', 'StatusLabel' => 'Status'];

    public function getTitle()
    {
        return 'Import ' . $this->ID;
    }

    public function getStatusLabel(): string
    {
        return $this->ImportedAt ? 'Importiert am ' . $this->dbObject('ImportedAt')->Format('dd.MM.y HH:mm') : ($this->Report ? 'Geprüft' : 'Entwurf');
    }

    public function getCMSFields()
    {
        $fields = FieldList::create(ReadonlyField::create('StatusInfo', 'Status', $this->getStatusLabel()));
        if (!$this->ImportedAt) {
            $fields->push(LiteralField::create('Help', '<div class="alert alert-info"><p>CSV-Datei hochladen, speichern, „Datei prüfen“, dann „Importieren“. Es gehen keine E-Mails raus.</p>'
                . '<p>Nötige Spalten: DG-Nr, Name (oder Vorname und Nachname), PLZ, Ort. Erkannt werden auch: Anrede, Straße, Hausnummer, Ortsteil, Bundesland, Land, E-Mail 1, E-Mail 2, Tel 1, Tel 2, '
                . 'Breite, Länge, Haus, Garten, Anmerkungen (mit Kürzeln), Weitere Personen, Status (NG), ADFC-Nr, Zahlungsart, IBAN, BIC, Kontoinhaber, Mandatsreferenz, Mandatsdatum.</p></div>'));
            $fields->push(UploadField::create('CsvFile', 'CSV-Datei')->setAllowedExtensions(['csv', 'txt'])->setFolderName('Import')->setAllowedMaxFileNumber(1));
            $fields->push(CheckboxField::create('UpdateExisting', 'Vorhandene Mitglieder mit gleicher DG-Nummer aktualisieren'));
            $fields->push(CheckboxField::create('ShowInPortal', 'Einwilligung liegt vor: Einträge im Mitgliederbereich, im Verzeichnis und in den Navi-Dateien zeigen'));
        }
        if ($this->Report) {
            $fields->push(LiteralField::create('ReportInfo', '<h3>Ergebnis</h3><pre style="white-space:pre-wrap">' . htmlspecialchars((string) $this->Report) . '</pre>'));
        }

        return $fields;
    }

    public function runImport(bool $dryRun): ImportReport
    {
        if ($this->ImportedAt) {
            throw new LogicException('Dieser Import ist schon gelaufen. Legen Sie für eine neue Datei einen neuen Import an.');
        }
        $file = $this->CsvFile();
        $csv = $file->exists() ? (string) $file->getString() : '';
        if ($csv === '') {
            throw new LogicException('Bitte laden Sie zuerst eine CSV-Datei hoch und speichern Sie.');
        }
        $report = HostImporter::create()->run($csv, (bool) $this->UpdateExisting, (bool) $this->ShowInPortal, $dryRun);
        $this->Report = ($dryRun ? "Nur geprüft, noch nichts gespeichert.\n\n" : '') . $report->text();
        if (!$dryRun) {
            $this->ImportedAt = DBDatetime::now()->getValue();
            $this->CsvFileID = 0;
        }
        $this->write();
        if (!$dryRun) {
            $file->deleteFile();
            $file->doArchive();
        }

        return $report;
    }

    public function canEdit($member = null)
    {
        return !$this->ImportedAt && $this->canView($member);
    }
}
