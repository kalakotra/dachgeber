<?php

declare(strict_types=1);

namespace App\Billing;

use App\Membership\Host;
use App\Membership\OperatorOnly;
use App\Support\Money;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldConfig_RecordViewer;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\HasManyList;

/**
 * One direct debit file for the bank. The file is kept encrypted because it holds account numbers.
 *
 * @property string $CollectOn
 * @property string $FileEncrypted
 * @property int $Transfers
 * @property int $TotalCents
 * @property string $BookedOn
 * @method HasManyList<Due> Dues()
 */
class SepaRun extends DataObject
{
    use OperatorOnly;

    /** Days between the announcement mail and the debit. */
    private static int $notice_days = 14;

    private static string $table_name = 'DG_SepaRun';

    private static string $singular_name = 'Lastschriftlauf';

    private static string $plural_name = 'Lastschriftläufe';

    private static array $db = [
        'CollectOn' => 'Date',
        'FileEncrypted' => 'Text',
        'Transfers' => 'Int',
        'TotalCents' => 'Int',
        'BookedOn' => 'Date',
    ];

    private static array $has_many = ['Dues' => Due::class];

    private static string $default_sort = 'ID DESC';

    private static array $summary_fields = ['ID' => 'Nr.', 'CollectOn.Nice' => 'Einzug am', 'Transfers' => 'Lastschriften', 'Total' => 'Summe', 'StatusLabel' => 'Status'];

    public function getTitle()
    {
        return 'Lastschriftlauf ' . $this->ID;
    }

    public function getTotal(): string
    {
        return Money::format((int) $this->TotalCents);
    }

    public function getStatusLabel(): string
    {
        return match (true) {
            (bool) $this->BookedOn => 'Gebucht',
            (bool) $this->FileEncrypted => 'Datei erstellt',
            default => 'Entwurf',
        };
    }

    public function isDraft(): bool
    {
        return !$this->FileEncrypted;
    }

    public function getCMSFields()
    {
        $earliest = date('Y-m-d', strtotime(Host::today() . ' +' . (int) static::config()->get('notice_days') . ' days'));
        $fields = FieldList::create(ReadonlyField::create('StatusInfo', 'Status', $this->getStatusLabel()));
        if ($this->isDraft()) {
            $fields->push(DateField::create('CollectOn', 'Einzug am')->setMinDate($earliest)
                ->setDescription('Frühestens in 14 Tagen: Die Mitglieder bekommen vorher eine Ankündigung per E-Mail.'));
            $fields->push(LiteralField::create('Help', '<p class="alert alert-info">Erst speichern, dann „Lastschriftdatei erstellen“. Dabei werden alle offenen Beiträge mit gültigem Mandat eingesammelt.</p>'));
        } else {
            $fields->push(ReadonlyField::create('CollectOnInfo', 'Einzug am', $this->dbObject('CollectOn')->Format('dd.MM.y')));
            $fields->push(ReadonlyField::create('TransfersInfo', 'Lastschriften', $this->Transfers));
            $fields->push(ReadonlyField::create('TotalInfo', 'Summe', $this->getTotal()));
            $fields->push(GridField::create('Dues', 'Beiträge', $this->Dues(), GridFieldConfig_RecordViewer::create()));
        }

        return $fields;
    }

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        if ($this->isDraft() && (!$this->CollectOn || $this->CollectOn < date('Y-m-d', strtotime(Host::today() . ' +' . (int) static::config()->get('notice_days') . ' days')))) {
            $result->addFieldError('CollectOn', 'Bitte wählen Sie einen Tag, der mindestens 14 Tage in der Zukunft liegt.');
        }

        return $result;
    }

    public function canDelete($member = null)
    {
        return $this->isDraft() && $this->canView($member);
    }
}
