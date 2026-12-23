<?php

declare(strict_types=1);

namespace App\Extensions\Elements;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;

/** @property string $TextLayout */
class TextMediaExtension extends Extension
{
    private static array $db = ['TextLayout' => "Enum('split,article','split')"];

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->removeByName('TextLayout');
        $fields->addFieldToTab('Root.Settings', DropdownField::create('TextLayout', 'Darstellung', [
            'split' => 'Zwei Spalten: Bild oder Überschrift links, Text rechts', 'article' => 'Eine Spalte (Textseiten)',
        ]));
    }
}
