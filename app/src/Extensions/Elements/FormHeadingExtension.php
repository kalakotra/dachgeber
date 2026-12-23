<?php

declare(strict_types=1);

namespace App\Extensions\Elements;

use SilverStripe\Core\Extension;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;

/** Gives the form block the same `$Heading` helper as the module's elements. */
class FormHeadingExtension extends Extension
{
    public function Heading(string $classes = ''): ?DBHTMLText
    {
        $element = $this->getOwner();
        if (!$element->ShowTitle || trim((string) $element->Title) === '') {
            return null;
        }

        /** @var DBHTMLText $field */
        $field = DBField::create_field('HTMLFragment', sprintf(
            '<h2 class="%s">%s</h2>',
            htmlspecialchars($classes, ENT_QUOTES),
            htmlspecialchars((string) $element->Title, ENT_QUOTES),
        ));

        return $field;
    }
}
