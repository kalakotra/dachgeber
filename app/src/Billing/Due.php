<?php

declare(strict_types=1);

namespace App\Billing;

use App\Membership\Host;
use App\Membership\OperatorOnly;
use App\Support\Money;
use SilverStripe\ORM\DataObject;

/**
 * One amount a member owes: annual fee or joining fee.
 *
 * @property string $Kind
 * @property int $Year
 * @property int $AmountCents
 * @property string $Status
 * @property string $PaidOn
 * @property int $HostID
 * @property int $SepaRunID
 * @method Host Host()
 * @method SepaRun SepaRun()
 */
class Due extends DataObject
{
    use OperatorOnly;

    public const ANNUAL = 'annual';
    public const JOINING = 'joining';

    public const OPEN = 'open';
    public const COLLECTING = 'collecting';
    public const PAID = 'paid';
    public const RETURNED = 'returned';
    public const CANCELLED = 'cancelled';

    private static string $table_name = 'DG_Due';

    private static string $singular_name = 'Beitrag';

    private static string $plural_name = 'Beiträge';

    private static array $db = [
        'Kind' => "Enum('annual,joining','annual')",
        'Year' => 'Int',
        'AmountCents' => 'Int',
        'Status' => "Enum('open,collecting,paid,returned,cancelled','open')",
        'PaidOn' => 'Date',
    ];

    private static array $has_one = ['Host' => Host::class, 'SepaRun' => SepaRun::class];

    private static array $indexes = [
        'HostYearKind' => ['type' => 'unique', 'columns' => ['HostID', 'Year', 'Kind']],
        'Status' => true,
    ];

    private static array $defaults = ['Kind' => self::ANNUAL, 'Status' => self::OPEN];

    private static string $default_sort = 'Year DESC, ID DESC';

    private static array $summary_fields = ['Host.Title' => 'Mitglied', 'Label' => 'Beitrag', 'Amount' => 'Betrag', 'MethodLabel' => 'Zahlungsart', 'StatusLabel' => 'Status', 'PaidOn.Nice' => 'Bezahlt am'];

    private static array $searchable_fields = ['Year', 'Status', 'Kind', 'Host.Number', 'Host.Surname'];

    public function fieldLabels($includerelations = true)
    {
        return array_merge(parent::fieldLabels($includerelations), [
            'Kind' => 'Art', 'Year' => 'Jahr', 'AmountCents' => 'Betrag in Cent', 'Status' => 'Status', 'PaidOn' => 'Bezahlt am',
            'Host' => 'Mitglied', 'Host.Number' => 'DG-Nummer', 'Host.Surname' => 'Nachname', 'SepaRun' => 'Lastschriftlauf',
        ]);
    }

    public function getLabel(): string
    {
        return $this->Kind === self::JOINING ? 'Einmalige Aufnahme' : 'Beitrag ' . $this->Year;
    }

    public function getTitle()
    {
        return $this->getLabel();
    }

    public function getAmount(): string
    {
        return Money::format((int) $this->AmountCents);
    }

    public function getMethodLabel(): string
    {
        return $this->Host()->hasMandate() ? 'Lastschrift' : 'Überweisung';
    }

    public function getStatusLabel(): string
    {
        return [
            self::OPEN => 'Offen', self::COLLECTING => 'Lastschrift läuft', self::PAID => 'Bezahlt',
            self::RETURNED => 'Rücklastschrift', self::CANCELLED => 'Erlassen',
        ][$this->Status] ?? '';
    }

    public function isUnpaid(): bool
    {
        return in_array($this->Status, [self::OPEN, self::RETURNED], true);
    }
}
