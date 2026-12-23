<?php

declare(strict_types=1);

namespace App\Extensions\Elements;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;

/** @property string $Variant */
class HeroExtension extends Extension
{
    private static array $db = ['Variant' => "Enum('home,compact','compact')"];

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->removeByName('Variant');
        $fields->addFieldToTab('Root.Settings', DropdownField::create('Variant', 'Darstellung', [
            'home' => 'Groß mit Häuserzeichnung (Startseite)', 'compact' => 'Kompakt (Unterseiten)',
        ]));
    }

    /** The hero lays out itself, see ElementHolder.ss. */
    public function getHasOwnContainer(): bool
    {
        return true;
    }
}
