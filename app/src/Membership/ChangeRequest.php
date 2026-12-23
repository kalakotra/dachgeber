<?php

declare(strict_types=1);

namespace App\Membership;

use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\ReadonlyField;
use SilverStripe\ORM\DataObject;

/**
 * A member's „Rückmeldung“: the changed fields, waiting for the operator.
 *
 * @property string $Status
 * @property string $Payload JSON of the changed values; an IBAN is stored encrypted
 * @property string $Message
 * @method Host Host()
 */
class ChangeRequest extends DataObject
{
    use OperatorOnly;

    public const OPEN = 'open';
    public const APPLIED = 'applied';
    public const REJECTED = 'rejected';

    private static string $table_name = 'DG_ChangeRequest';

    private static string $singular_name = 'Rückmeldung';

    private static string $plural_name = 'Rückmeldungen';

    private static array $db = [
        'Status' => "Enum('open,applied,rejected','open')",
        'Payload' => 'Text',
        'Message' => 'Text',
    ];

    private static array $has_one = ['Host' => Host::class];

    private static array $defaults = ['Status' => self::OPEN];

    private static string $default_sort = '"DG_ChangeRequest"."Status" = \'open\' DESC, "DG_ChangeRequest"."ID" DESC';

    private static array $summary_fields = ['Created.Nice' => 'Eingang', 'Host.Title' => 'Mitglied', 'ChangedLabels' => 'Geändert', 'StatusLabel' => 'Status'];

    /** @return array<string,mixed> */
    public function getValues(): array
    {
        $values = json_decode((string) $this->Payload, true);

        return is_array($values) ? $values : [];
    }

    public function getStatusLabel(): string
    {
        return [self::OPEN => 'Offen', self::APPLIED => 'Übernommen', self::REJECTED => 'Abgelehnt'][$this->Status] ?? '';
    }

    public function getChangedLabels(): string
    {
        return implode(', ', array_map(HostInput::label(...), array_keys($this->getValues())));
    }

    public function getCMSFields()
    {
        $host = $this->Host();
        $rows = '';
        foreach ($this->getValues() as $name => $new) {
            $rows .= sprintf(
                '<tr><th scope="row">%s</th><td>%s</td><td><strong>%s</strong></td></tr>',
                htmlspecialchars(HostInput::label($name)),
                nl2br(htmlspecialchars($this->Status === self::OPEN ? HostInput::display($name, HostInput::current($host, $name)) : '')),
                nl2br(htmlspecialchars(HostInput::display($name, $new))),
            );
        }

        return FieldList::create(
            ReadonlyField::create('HostInfo', 'Mitglied', $host->getTitle()),
            ReadonlyField::create('StatusInfo', 'Status', $this->getStatusLabel()),
            LiteralField::create('Diff', '<table class="table"><thead><tr><th>Feld</th><th>Bisher</th><th>Neu</th></tr></thead><tbody>' . $rows . '</tbody></table>'),
            ReadonlyField::create('MessageInfo', 'Hinweis des Mitglieds', $this->Message ?: 'keiner'),
        );
    }

    public function canCreate($member = null, $context = [])
    {
        return false;
    }
}
