<?php

declare(strict_types=1);

namespace App\Membership;

use App\Billing\Due;
use App\Billing\MandateService;
use App\Support\Cipher;
use App\Support\Countries;
use App\Support\Iban;
use SilverStripe\Forms\CheckboxSetField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig_RecordEditor;
use SilverStripe\Forms\GridField\GridFieldConfig_RecordViewer;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\ORM\HasManyList;
use SilverStripe\Security\Member;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * One entry of the directory: a member with a place to sleep.
 *
 * @property int $Number DG member number, 0 until approved
 * @property string $Status
 * @property bool $HostOnly
 * @property string $Salutation
 * @property string $FirstName
 * @property string $Surname
 * @property string $Street
 * @property string $PostalCode
 * @property string $City
 * @property string $District
 * @property string $Region
 * @property string $Country
 * @property string $EmailPublic
 * @property string $EmailPrivate
 * @property string $Phone
 * @property string $Mobile
 * @property float $Latitude
 * @property float $Longitude
 * @property int $PlacesHouse
 * @property int $PlacesGarden
 * @property string $Features
 * @property string $Notes
 * @property bool $IsAdfc
 * @property string $AdfcNumber
 * @property bool $StartsNow
 * @property string $AccessFrom
 * @property string $LeavesOn
 * @property bool $ShowInPortal
 * @property string $PaymentMethod
 * @property string $AccountHolder
 * @property string $IbanEncrypted
 * @property string $IbanMasked
 * @property string $Bic
 * @property string $MandateReference
 * @property string $MandateSignedOn
 * @property bool $MandateUsed
 * @property int $MandateSequence
 * @property int $MemberID
 * @method Member Member()
 * @method HasManyList<HouseholdPerson> Persons()
 * @method HasManyList<Due> Dues()
 */
class Host extends DataObject
{
    use OperatorOnly;

    public const SEPA = 'sepa';
    public const TRANSFER = 'transfer';

    private static string $table_name = 'DG_Host';

    private static string $singular_name = 'Mitglied';

    private static string $plural_name = 'Mitglieder';

    private static array $db = [
        'Number' => 'Int',
        'Status' => 'Varchar(16)',
        'HostOnly' => 'Boolean',
        'Salutation' => 'Varchar(20)',
        'FirstName' => 'Varchar(80)',
        'Surname' => 'Varchar(80)',
        'Street' => 'Varchar(160)',
        'PostalCode' => 'Varchar(16)',
        'City' => 'Varchar(120)',
        'District' => 'Varchar(120)',
        'Region' => 'Varchar(120)',
        'Country' => 'Varchar(2)',
        'EmailPublic' => 'Varchar(254)',
        'EmailPrivate' => 'Varchar(254)',
        'Phone' => 'Varchar(40)',
        'Mobile' => 'Varchar(40)',
        'Latitude' => 'Decimal(9,6)',
        'Longitude' => 'Decimal(9,6)',
        'PlacesHouse' => 'Int',
        'PlacesGarden' => 'Int',
        'Features' => 'Varchar(255)',
        'Notes' => 'Text',
        'IsAdfc' => 'Boolean',
        'AdfcNumber' => 'Varchar(8)',
        'StartsNow' => 'Boolean',
        'AccessFrom' => 'Date',
        'LeavesOn' => 'Date',
        'ShowInPortal' => 'Boolean',
        'ConsentAt' => 'Datetime',
        'ConsentText' => 'Text',
        'PaymentMethod' => "Enum('transfer,sepa','transfer')",
        'AccountHolder' => 'Varchar(120)',
        'IbanEncrypted' => 'Text',
        'IbanMasked' => 'Varchar(16)',
        'Bic' => 'Varchar(11)',
        'MandateReference' => 'Varchar(35)',
        'MandateSignedOn' => 'Date',
        'MandateUsed' => 'Boolean',
        'MandateSequence' => 'Int',
        'ConfirmTokenHash' => 'Varchar(64)',
        'InvitedAt' => 'Datetime',
        'InternalNote' => 'Text',
    ];

    private static array $has_one = ['Member' => Member::class];

    private static array $has_many = [
        'Persons' => HouseholdPerson::class,
        'Dues' => Due::class,
        'Changes' => ChangeRequest::class,
    ];

    private static array $cascade_deletes = ['Persons', 'Dues', 'Changes'];

    private static array $indexes = [
        'Number' => true,
        'Status' => true,
        'EmailPrivate' => true,
        'PostalCode' => true,
        'LatLon' => ['type' => 'index', 'columns' => ['Latitude', 'Longitude']],
    ];

    private static array $defaults = [
        'Status' => 'pending',
        'Country' => 'DE',
        'ShowInPortal' => true,
        'PaymentMethod' => self::TRANSFER,
    ];

    private static string $default_sort = 'Number DESC, ID DESC';

    private static array $summary_fields = ['Number', 'FullName', 'PostalCode', 'City', 'StatusLabel', 'TypeLabel', 'EmailPrivate'];

    private static array $searchable_fields = ['Number', 'Surname', 'FirstName', 'PostalCode', 'City', 'EmailPrivate', 'Status', 'HostOnly'];

    public function fieldLabels($includerelations = true)
    {
        return array_merge(parent::fieldLabels($includerelations), [
            'Number' => 'DG-Nummer', 'FullName' => 'Name', 'Status' => 'Status', 'StatusLabel' => 'Status', 'TypeLabel' => 'Art',
            'HostOnly' => 'Nur-Gastgeber', 'Salutation' => 'Anrede', 'FirstName' => 'Vorname', 'Surname' => 'Nachname',
            'Street' => 'Straße und Hausnummer', 'PostalCode' => 'PLZ', 'City' => 'Ort', 'District' => 'Ortsteil',
            'Region' => 'Bundesland/Kanton', 'Country' => 'Land', 'EmailPublic' => 'E-Mail für Mitglieder',
            'EmailPrivate' => 'E-Mail für Login und Verwaltung', 'Phone' => 'Telefon', 'Mobile' => 'Handy', 'Latitude' => 'Breite',
            'Longitude' => 'Länge', 'PlacesHouse' => 'Plätze im Haus', 'PlacesGarden' => 'Kleinzelte im Garten',
            'Features' => 'Ausstattung', 'Notes' => 'Anmerkungen', 'IsAdfc' => 'ADFC-Vollmitglied', 'AdfcNumber' => 'ADFC-Mitgliedsnummer',
            'StartsNow' => 'Möchte sofort übernachten', 'AccessFrom' => 'Zugang zu Adressen ab', 'LeavesOn' => 'Austritt zum',
            'ShowInPortal' => 'Einwilligung liegt vor, in Karte und Verzeichnis zeigen', 'PaymentMethod' => 'Zahlungsart',
            'AccountHolder' => 'Kontoinhaber*in', 'Bic' => 'BIC', 'InternalNote' => 'Interne Notiz', 'Persons' => 'Haushalt', 'Dues' => 'Beiträge',
        ]);
    }

    /** Entries members may see: approved, with consent, not left. */
    public static function listed(): DataList
    {
        return static::get()
            ->filter(['Status' => HostStatus::Active->value, 'ShowInPortal' => true])
            ->where(['"DG_Host"."LeavesOn" IS NULL OR "DG_Host"."LeavesOn" > ?' => self::today()]);
    }

    public static function located(DataList $hosts): DataList
    {
        return $hosts->where('"DG_Host"."Latitude" <> 0 OR "DG_Host"."Longitude" <> 0');
    }

    public static function today(): string
    {
        return date('Y-m-d', DBDatetime::now()->getTimestamp());
    }

    public function getStatusEnum(): HostStatus
    {
        return HostStatus::tryFrom((string) $this->Status) ?? HostStatus::Pending;
    }

    public function getStatusLabel(): string
    {
        return $this->getStatusEnum()->label() . ($this->LeavesOn && $this->getStatusEnum() === HostStatus::Active
            ? ', Austritt zum ' . $this->dbObject('LeavesOn')->Format('dd.MM.y') : '');
    }

    public function getTypeLabel(): string
    {
        return $this->HostOnly ? 'Nur-Gastgeber' : 'Aktives Mitglied';
    }

    public function getFullName(): string
    {
        return trim($this->FirstName . ' ' . $this->Surname);
    }

    public function getTitle()
    {
        return ($this->Number ? $this->Number . ' ' : '') . $this->getFullName();
    }

    public function getCountryName(): string
    {
        return Countries::name($this->Country);
    }

    public function getPlaceName(): string
    {
        $parts = explode(',', (string) $this->City);

        return trim($parts[0]) . ($this->District ? ', ' . $this->District : '');
    }

    /** Still a member on that day (approved and not left). */
    public function isCurrent(): bool
    {
        return $this->getStatusEnum() === HostStatus::Active && (!$this->LeavesOn || $this->LeavesOn > self::today());
    }

    /** May see names, addresses and phone numbers of the others. */
    public function hasDirectoryAccess(): bool
    {
        return $this->isCurrent() && !$this->HostOnly && $this->AccessFrom && $this->AccessFrom <= self::today();
    }

    public function hasLocation(): bool
    {
        return (float) $this->Latitude !== 0.0 || (float) $this->Longitude !== 0.0;
    }

    /** @return list<string> */
    public function getFeatureCodes(): array
    {
        return HostFeature::decode($this->Features);
    }

    public function getFeatureText(): string
    {
        return implode(', ', array_map(HostFeature::label(...), $this->getFeatureCodes()));
    }

    public function getFeatureAbbreviations(): string
    {
        return implode(', ', array_map(HostFeature::abbreviation(...), $this->getFeatureCodes()));
    }

    public function getBeds(): string
    {
        $house = (int) $this->PlacesHouse;
        $garden = (int) $this->PlacesGarden;
        $parts = array_filter([
            $house > 0 ? ($house === 1 ? '1 Platz im Haus' : $house . ' Plätze im Haus') : null,
            $garden > 0 ? ($garden === 1 ? '1 Zelt im Garten' : $garden . ' Zelte im Garten') : null,
        ]);

        return $parts === [] ? 'Plätze bitte erfragen' : implode(', ', $parts);
    }

    public function getPhoneList(): ArrayList
    {
        $list = ArrayList::create();
        foreach (array_unique(array_filter([(string) $this->Phone, (string) $this->Mobile])) as $phone) {
            $list->push(ArrayData::create(['Label' => $phone, 'Href' => 'tel:' . preg_replace('/(?!^\+)[^\d]/', '', $phone)]));
        }

        return $list;
    }

    public function hasMandate(): bool
    {
        return $this->PaymentMethod === self::SEPA && $this->IbanEncrypted && $this->MandateReference && $this->MandateSignedOn;
    }

    public function getIban(): string
    {
        return $this->IbanEncrypted ? Cipher::decrypt((string) $this->IbanEncrypted) : '';
    }

    public static function nextNumber(): int
    {
        return max((int) static::get()->max('Number') + 1, (int) SiteConfig::current_site_config()->MinimumNumber);
    }

    public function getCMSFields()
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->removeByName([
                'Status', 'IbanEncrypted', 'IbanMasked', 'ConfirmTokenHash', 'MandateReference', 'MandateSignedOn', 'MandateUsed',
                'MandateSequence', 'Member', 'MemberID', 'InvitedAt', 'ConsentAt', 'ConsentText', 'Persons', 'Dues', 'Changes', 'AccountHolder', 'Bic', 'PaymentMethod',
                'Number', 'Features', 'Country', 'Salutation',
            ]);
            $fields->addFieldsToTab('Root.Main', [
                ReadonlyField::create('StatusInfo', 'Status', $this->getStatusLabel()),
                ReadonlyField::create('NumberInfo', 'DG-Nummer', $this->Number ?: 'wird bei der Freigabe vergeben'),
                DropdownField::create('Salutation', $this->fieldLabel('Salutation'), ['Frau' => 'Frau', 'Herr' => 'Herr', 'Familie' => 'Familie'])->setEmptyString('keine Angabe'),
            ], 'HostOnly');
            $fields->insertAfter('Region', DropdownField::create('Country', $this->fieldLabel('Country'), Countries::options()));
            $fields->insertAfter('PlacesGarden', CheckboxSetField::create('FeatureSelection', $this->fieldLabel('Features'), HostFeature::options(), $this->getFeatureCodes()));
            // Text fields: the number field of a German CMS refuses the point used by every map.
            $fields->replaceField('Latitude', TextField::create('Latitude', $this->fieldLabel('Latitude'))
                ->setDescription('Dezimalgrad mit Punkt oder Komma, z. B. 53.0793. Leer oder 0: Punkt aus der Adresse ermitteln (Aktion „Punkt aus Adresse setzen“).'));
            $fields->replaceField('Longitude', TextField::create('Longitude', $this->fieldLabel('Longitude'))->setDescription('Dezimalgrad, z. B. 8.8017.'));
            $fields->dataFieldByName('InternalNote')?->setDescription('Sehen nur Sie, nie die Mitglieder.');
            $fields->replaceField('Notes', TextareaField::create('Notes', $this->fieldLabel('Notes'))->setRows(3));

            $fields->findOrMakeTab('Root.Zahlung', 'Zahlung');
            $fields->addFieldsToTab('Root.Zahlung', [
                DropdownField::create('PaymentMethod', $this->fieldLabel('PaymentMethod'), [self::TRANSFER => 'Überweisung', self::SEPA => 'SEPA-Lastschrift']),
                TextField::create('AccountHolder', $this->fieldLabel('AccountHolder')),
                ReadonlyField::create('IbanInfo', 'Gespeicherte IBAN', $this->IbanMasked ?: 'keine'),
                TextField::create('NewIban', 'Neue IBAN')->setDescription(
                    Cipher::isAvailable()
                        ? 'Nur ausfüllen, wenn ein unterschriebenes Mandat für dieses Konto vorliegt. Es entsteht eine neue Mandatsreferenz.'
                        : 'Bankdaten lassen sich erst speichern, wenn DATA_ENCRYPTION_KEY in der .env gesetzt ist.',
                )->setDisabled(!Cipher::isAvailable()),
                TextField::create('Bic', $this->fieldLabel('Bic')),
                ReadonlyField::create('MandateInfo', 'Mandat', $this->MandateReference
                    ? $this->MandateReference . ' vom ' . $this->dbObject('MandateSignedOn')->Format('dd.MM.y') : 'kein Mandat'),
            ]);
            if ($this->isInDB()) {
                $fields->addFieldToTab('Root.Zahlung', GridField::create('Dues', 'Beiträge', $this->Dues(), GridFieldConfig_RecordViewer::create()));
                $fields->findOrMakeTab('Root.Haushalt', 'Haushalt');
                $fields->addFieldToTab('Root.Haushalt', GridField::create('Persons', 'Weitere Personen auf dem Ausweis', $this->Persons(), GridFieldConfig_RecordEditor::create()));
                if ($this->ConsentAt) {
                    $fields->findOrMakeTab('Root.Einwilligung', 'Einwilligung');
                    $fields->addFieldsToTab('Root.Einwilligung', [
                        ReadonlyField::create('ConsentAtInfo', 'Erteilt am', $this->dbObject('ConsentAt')->Format('dd.MM.y HH:mm')),
                        ReadonlyField::create('ConsentTextInfo', 'Wortlaut', (string) $this->ConsentText),
                    ]);
                }
            }
        });

        return parent::getCMSFields();
    }

    /** CMS form hooks for the two virtual fields. */
    public function saveFeatureSelection($value): void
    {
        $this->Features = HostFeature::encode(is_array($value) ? $value : (array) json_decode((string) $value, true));
    }

    public function saveNewIban($value): void
    {
        $value = Iban::normalise((string) $value);
        if ($value !== '' && Iban::isValid($value)) {
            MandateService::create()->sign($this, $value, (string) ($this->AccountHolder ?: $this->getFullName()), (string) $this->Bic);
        } elseif ($value !== '') {
            $this->invalidIban = true;
        }
    }

    public function saveLatitude($value): void
    {
        $this->saveCoordinate('Latitude', (string) $value);
    }

    public function saveLongitude($value): void
    {
        $this->saveCoordinate('Longitude', (string) $value);
    }

    private function saveCoordinate(string $field, string $value): void
    {
        $value = str_replace(',', '.', trim($value));
        if ($value === '' || is_numeric($value)) {
            $this->$field = (float) $value;
        } else {
            $this->invalidCoordinates[] = $field;
        }
    }

    /** @var list<string> */
    private array $invalidCoordinates = [];

    private bool $invalidIban = false;

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        foreach ($this->invalidCoordinates as $field) {
            $result->addFieldError($field, 'Bitte geben Sie Dezimalgrad an, zum Beispiel 53.0793.');
        }
        if ($this->invalidIban) {
            $result->addFieldError('NewIban', 'Die IBAN ist nicht gültig. Bitte prüfen Sie die Ziffern.');
        }
        if ((int) $this->Number > 0 && static::get()->filter('Number', (int) $this->Number)->exclude('ID', (int) $this->ID)->exists()) {
            $result->addError(sprintf('Die DG-Nummer %d ist schon vergeben.', $this->Number));
        }
        if (abs((float) $this->Latitude) > 90 || abs((float) $this->Longitude) > 180) {
            $result->addError('Die Koordinaten liegen außerhalb der Erde. Breite −90 bis 90, Länge −180 bis 180.');
        }

        return $result;
    }

    protected function onBeforeWrite(): void
    {
        parent::onBeforeWrite();
        $this->Country = strtoupper((string) $this->Country) ?: 'DE';
        $this->EmailPrivate = mb_strtolower(trim((string) $this->EmailPrivate));
        $this->EmailPublic = trim((string) $this->EmailPublic);
    }

    protected function onAfterWrite(): void
    {
        parent::onAfterWrite();
        if ($this->isChanged('Status') || $this->isChanged('Latitude') || $this->isChanged('PostalCode')) {
            \App\Directory\RegionCounter::flushCounts();
        }
    }
}
