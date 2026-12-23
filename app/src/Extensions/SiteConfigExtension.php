<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Support\Iban;
use App\Support\Money;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\EmailField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\Forms\NumericField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;

/** Contact data, fees, bank data and the consent texts of the application form. */
class SiteConfigExtension extends Extension
{
    public const CONSENT_RULES = '<p>Ich bin bereit, andere Mitglieder nach Anfrage und bei Verfügbarkeit für eine Nacht kostenfrei aufzunehmen, und halte mich an die <a href="/regeln">Regeln</a>.</p>';
    public const CONSENT_DATA = '<p>Ich willige ein, dass meine Angaben gespeichert und aktiven Mitgliedern in Karte, Verzeichnis und Navi-Dateien gezeigt werden. Die Einwilligung kann ich jederzeit widerrufen. Mehr in der <a href="/datenschutzerklaerung">Datenschutzerklärung</a>.</p>';

    private static array $db = [
        'OwnerName' => 'Varchar(120)', 'Street' => 'Varchar(120)', 'PostalCode' => 'Varchar(16)', 'City' => 'Varchar(80)',
        'ContactPhone' => 'Varchar(40)', 'ContactEmail' => 'Varchar(254)', 'OperatorEmail' => 'Varchar(254)', 'FooterText' => 'Text',
        'FeeStandardCents' => 'Int', 'FeeAdfcCents' => 'Int', 'FeeJoiningCents' => 'Int', 'CurrentFeeYear' => 'Int', 'MinimumNumber' => 'Int',
        'BankHolder' => 'Varchar(70)', 'BankIban' => 'Varchar(42)', 'BankBic' => 'Varchar(11)', 'BankName' => 'Varchar(80)', 'SepaCreditorId' => 'Varchar(35)',
        'ConsentRules' => 'HTMLText', 'ConsentData' => 'HTMLText', 'MapTileUrl' => 'Varchar(255)',
    ];

    private static array $has_one = ['DefaultOGImage' => Image::class];

    private static array $owns = ['DefaultOGImage'];

    private static array $defaults = [
        'FeeStandardCents' => 1800, 'FeeAdfcCents' => 1200, 'FeeJoiningCents' => 300,
        'ConsentRules' => self::CONSENT_RULES, 'ConsentData' => self::CONSENT_DATA,
        'MapTileUrl' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    ];

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->addFieldsToTab('Root.Kontakt', [
            TextField::create('OwnerName', 'Name'), TextField::create('Street', 'Straße und Hausnummer'),
            TextField::create('PostalCode', 'PLZ'), TextField::create('City', 'Ort'), TextField::create('ContactPhone', 'Telefon'),
            EmailField::create('ContactEmail', 'E-Mail, die Besucher sehen')->setDescription('Auch Antwortadresse aller automatischen E-Mails.'),
            EmailField::create('OperatorEmail', 'E-Mail für neue Anmeldungen, Rückmeldungen, Austritte und Anfragen'),
            TextareaField::create('FooterText', 'Text im Seitenfuß')->setRows(2),
            UploadField::create('DefaultOGImage', 'Standardbild für soziale Netzwerke (1200 × 630)')->setAllowedFileCategories('image/supported')->setFolderName('SEO'),
        ]);
        $fields->addFieldsToTab('Root.Beiträge', [
            NumericField::create('FeeStandardCents', 'Jahresbeitrag in Cent')->setDescription('1800 = 18 €'),
            NumericField::create('FeeAdfcCents', 'Jahresbeitrag für ADFC-Vollmitglieder in Cent'),
            NumericField::create('FeeJoiningCents', 'Einmalige Aufnahme in Cent'),
            NumericField::create('CurrentFeeYear', 'Laufendes Beitragsjahr')->setHTML5(true)
                ->setDescription('Für dieses Jahr zahlt, wer sofort übernachten will; das Folgejahr zahlen alle Neuen. Im Herbst auf das nächste Jahr stellen. 0: Kalenderjahr.'),
        ]);
        $fields->addFieldsToTab('Root.Zahlung', [
            TextField::create('BankHolder', 'Kontoinhaber')->setMaxLength(70), TextField::create('BankIban', 'IBAN'), TextField::create('BankBic', 'BIC'), TextField::create('BankName', 'Bank'),
            TextField::create('SepaCreditorId', 'Gläubiger-Identifikationsnummer')
                ->setDescription('Zum Beispiel DE98ZZZ09999999999. Ohne sie bietet das Formular nur Überweisung an.'),
        ]);
        $fields->addFieldsToTab('Root.Anmeldung', [
            NumericField::create('MinimumNumber', 'Neue DG-Nummern beginnen frühestens bei')->setHTML5(true)
                ->setDescription('Schützt Nummern, die auf alten Ausweisen stehen. Sonst zählt die höchste vergebene Nummer weiter.'),
            HTMLEditorField::create('ConsentRules', 'Zustimmung: Gegenseitigkeit und Regeln')->setRows(4),
            HTMLEditorField::create('ConsentData', 'Einwilligung: Anzeige der Angaben')->setRows(5)->setDescription('Der Wortlaut wird bei jeder Anmeldung mitgespeichert.'),
            TextField::create('MapTileUrl', 'Adresse der Kartenkacheln')->setDescription('Standard: OpenStreetMap. {z}, {x} und {y} werden ersetzt.'),
        ]);
    }

    protected function updateValidate(ValidationResult $result): void
    {
        $owner = $this->getOwner();
        if ($owner->BankIban && !Iban::isValid((string) $owner->BankIban)) {
            $result->addFieldError('BankIban', 'Die IBAN ist nicht gültig.');
        }
        if ($owner->SepaCreditorId && !preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{3}[A-Z0-9]{1,28}$/', (string) preg_replace('/\s+/', '', (string) $owner->SepaCreditorId))) {
            $result->addFieldError('SepaCreditorId', 'Die Gläubiger-ID hat in Deutschland 18 Zeichen, zum Beispiel DE98ZZZ09999999999.');
        }
        foreach (['FeeStandardCents', 'FeeAdfcCents', 'FeeJoiningCents'] as $field) {
            if ((int) $owner->$field < 0) {
                $result->addFieldError($field, 'Der Betrag darf nicht negativ sein.');
            }
        }
    }

    public function getFeeStandard(): string
    {
        return Money::format((int) $this->getOwner()->FeeStandardCents);
    }

    public function getFeeAdfc(): string
    {
        return Money::format((int) $this->getOwner()->FeeAdfcCents);
    }

    public function getFeeJoining(): string
    {
        return Money::format((int) $this->getOwner()->FeeJoiningCents);
    }

    /** Consent text as inline HTML, fit for a label. */
    public function getConsentHtml(string $field): string
    {
        $html = trim((string) $this->getOwner()->$field) ?: ($field === 'ConsentRules' ? self::CONSENT_RULES : self::CONSENT_DATA);

        return trim(strip_tags((string) preg_replace('#</p>\s*<p[^>]*>#i', '<br>', $html), ['a', 'strong', 'em', 'br']));
    }
}
