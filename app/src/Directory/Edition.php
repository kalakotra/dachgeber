<?php

declare(strict_types=1);

namespace App\Directory;

use App\Membership\OperatorOnly;
use SilverStripe\Assets\File;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\DataObject;

/**
 * An „Ausgabe“: the directory as files, made twice a year. Members download the newest finished one.
 *
 * @property string $Title
 * @property string $BuiltAt
 * @property int $Entries
 * @method File Pdf()
 * @method File Gpx()
 * @method File Kmz()
 */
class Edition extends DataObject
{
    use OperatorOnly;

    private static string $table_name = 'DG_Edition';

    private static string $singular_name = 'Ausgabe';

    private static string $plural_name = 'Ausgaben';

    private static array $db = [
        'Title' => 'Varchar(60)',
        'BuiltAt' => 'Datetime',
        'Entries' => 'Int',
    ];

    private static array $has_one = ['Pdf' => File::class, 'Gpx' => File::class, 'Kmz' => File::class];

    private static array $cascade_deletes = ['Pdf', 'Gpx', 'Kmz'];

    private static string $default_sort = 'ID DESC';

    private static array $summary_fields = ['Title' => 'Ausgabe', 'BuiltAt.Nice' => 'Erstellt', 'Entries' => 'Einträge'];

    public static function newest(): ?self
    {
        return static::get()->exclude('BuiltAt', null)->sort('BuiltAt', 'DESC')->first();
    }

    public function getCMSFields()
    {
        return FieldList::create(
            TextField::create('Title', 'Name der Ausgabe', $this->Title)->setDescription('Zum Beispiel 2027-1. Steht auf dem Verzeichnis und im Dateinamen.'),
            ReadonlyField::create('BuiltInfo', 'Erstellt', $this->BuiltAt ? $this->dbObject('BuiltAt')->Format('dd.MM.y HH:mm') . ', ' . $this->Entries . ' Einträge' : 'noch nicht'),
            LiteralField::create('Help', '<p class="alert alert-info">Speichern und dann „Dateien erstellen“. PDF, GPX und KMZ stehen danach im Mitgliederbereich bereit. Bei sehr vielen Einträgen geht es auch per Aufgabe „build-edition“.</p>'),
        );
    }

    public function validate(): \SilverStripe\Core\Validation\ValidationResult
    {
        $result = parent::validate();
        if (trim((string) $this->Title) === '') {
            $result->addFieldError('Title', 'Bitte geben Sie der Ausgabe einen Namen.');
        }

        return $result;
    }
}
