<?php

declare(strict_types=1);

namespace App\Membership;

use SilverStripe\ORM\DataObject;

/**
 * @property string $FirstName
 * @property string $Surname
 * @property int $HostID
 */
class HouseholdPerson extends DataObject
{
    use OperatorOnly;

    public const MAX_PER_HOST = 6;

    private static string $table_name = 'DG_HouseholdPerson';

    private static string $singular_name = 'Person im Haushalt';

    private static string $plural_name = 'Personen im Haushalt';

    private static array $db = [
        'FirstName' => 'Varchar(80)',
        'Surname' => 'Varchar(80)',
        'Sort' => 'Int',
    ];

    private static array $has_one = ['Host' => Host::class];

    private static string $default_sort = 'Sort ASC, ID ASC';

    private static array $summary_fields = ['FirstName', 'Surname'];

    public function fieldLabels($includerelations = true)
    {
        return array_merge(parent::fieldLabels($includerelations), ['FirstName' => 'Vorname', 'Surname' => 'Nachname']);
    }

    public function getTitle()
    {
        return trim($this->FirstName . ' ' . $this->Surname);
    }
}
