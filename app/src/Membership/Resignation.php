<?php

declare(strict_types=1);

namespace App\Membership;

use SilverStripe\ORM\DataObject;

/**
 * An „Austritt“ as sent from the public form (no login needed). The host is only linked when number and name match.
 *
 * @property int $Number
 * @property string $Name
 * @property string $Email
 * @property string $Message
 * @property string $Status
 * @property int $HostID
 * @method Host Host()
 */
class Resignation extends DataObject
{
    use OperatorOnly;

    public const OPEN = 'open';
    public const DONE = 'done';

    private static string $table_name = 'DG_Resignation';

    private static string $singular_name = 'Austritt';

    private static string $plural_name = 'Austritte';

    private static array $db = [
        'Number' => 'Int',
        'Name' => 'Varchar(160)',
        'Email' => 'Varchar(254)',
        'Message' => 'Text',
        'Status' => "Enum('open,done','open')",
    ];

    private static array $has_one = ['Host' => Host::class];

    private static array $defaults = ['Status' => self::OPEN];

    private static string $default_sort = '"DG_Resignation"."Status" = \'open\' DESC, "DG_Resignation"."ID" DESC';

    private static array $summary_fields = ['Created.Nice' => 'Eingang', 'Number' => 'DG-Nummer', 'Name' => 'Name', 'Host.Title' => 'Zugeordnet', 'StatusLabel' => 'Status'];

    public function fieldLabels($includerelations = true)
    {
        return array_merge(parent::fieldLabels($includerelations), [
            'Number' => 'DG-Nummer', 'Name' => 'Name', 'Email' => 'E-Mail', 'Message' => 'Nachricht', 'Status' => 'Status', 'Host' => 'Mitglied',
        ]);
    }

    public function getStatusLabel(): string
    {
        return $this->Status === self::DONE ? 'Erledigt' : 'Offen';
    }

    public function getTitle()
    {
        return sprintf('%d %s', $this->Number, $this->Name);
    }

    public function canCreate($member = null, $context = [])
    {
        return false;
    }
}
