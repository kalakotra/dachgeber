<?php

declare(strict_types=1);

namespace App\Elements;

use App\Directory\RegionCounter;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use YouWillLikeIT\Elements\Elements\ElementBase;

/**
 * Public map: how many places there are per region, never where one is.
 *
 * @property string $Content
 */
class ElementRegionMap extends ElementBase
{
    private static string $table_name = 'DG_ElementRegionMap';

    private static string $singular_name = 'Karte mit Zahlen je Region';

    private static string $plural_name = 'Karten mit Zahlen je Region';

    private static string $class_description = 'Deutschlandkarte mit der Zahl der Schlaf-Orte, automatisch aus der Datenbank';

    private static string $icon = 'font-icon-globe-1';

    private static bool $inline_editable = false;

    private static array $db = ['Content' => 'HTMLText'];

    /** @var array{total:int,abroad:int,regions:list<array{name:string,count:int,x:int,y:int,r:int}>}|null */
    private ?array $summary = null;

    public function getType(): string
    {
        return static::config()->get('singular_name');
    }

    public function getCMSFields(): FieldList
    {
        $this->beforeUpdateCMSFields(static function (FieldList $fields): void {
            $fields->replaceField('Content', HTMLEditorField::create('Content', 'Text neben der Karte')->setRows(8));
            $fields->addFieldToTab('Root.Main', LiteralField::create('MapHelp', '<p class="alert alert-info">Die Zahlen kommen stündlich aus der Mitgliederliste. Regionen mit weniger als ' . RegionCounter::MINIMUM . ' Schlaf-Orten zeigt die Karte nicht, damit niemand zu erkennen ist.</p>'));
        });

        return parent::getCMSFields();
    }

    public function getRegions(): ArrayList
    {
        return ArrayList::create(array_map(static fn (array $r): ArrayData => ArrayData::create([
            'Name' => $r['name'], 'Count' => $r['count'], 'X' => $r['x'], 'Y' => $r['y'], 'R' => $r['r'], 'TextY' => $r['y'] + 6,
        ]), $this->summary()['regions']));
    }

    public function getTotal(): string
    {
        return number_format($this->summary()['total'], 0, ',', '.');
    }

    public function getAbroad(): int
    {
        return $this->summary()['abroad'];
    }

    public function getSummary(): string
    {
        return $this->getTotal() . ' Schlaf-Orte';
    }

    /** @return array{total:int,abroad:int,regions:list<array{name:string,count:int,x:int,y:int,r:int}>} */
    private function summary(): array
    {
        return $this->summary ??= RegionCounter::create()->summary();
    }
}
