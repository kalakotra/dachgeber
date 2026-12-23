<?php

declare(strict_types=1);

namespace App\Extensions\Elements;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;

/** @property string $Variant */
class FeatureGridExtension extends Extension
{
    private static array $db = ['Variant' => "Enum('steps,links','steps')"];

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->removeByName('Variant');
        $fields->addFieldToTab('Root.Settings', DropdownField::create('Variant', 'Darstellung', [
            'steps' => 'Ablauf mit Nummern', 'links' => 'Liste mit Links',
        ]));
    }
}
