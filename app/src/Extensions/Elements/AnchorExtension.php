<?php

declare(strict_types=1);

namespace App\Extensions\Elements;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextField;
use SilverStripe\View\Parsers\URLSegmentFilter;

/**
 * Fixed jump mark for a block, e.g. „Mitgliedsgebuehr“ as on the old site.
 *
 * @property string $AnchorName
 */
class AnchorExtension extends Extension
{
    private static array $db = ['AnchorName' => 'Varchar(60)'];

    protected function updateCMSFields(FieldList $fields): void
    {
        $fields->removeByName('AnchorName');
        $fields->addFieldToTab('Root.Settings', TextField::create('AnchorName', 'Sprungmarke')->setDescription('Für Links direkt zu diesem Block, ohne #. Leer: wird automatisch vergeben.'));
    }

    protected function onBeforeWrite(): void
    {
        $owner = $this->getOwner();
        $owner->AnchorName = (string) preg_replace('/[^A-Za-z0-9_-]+/', '-', URLSegmentFilter::create()->getTransliterator()?->toASCII((string) $owner->AnchorName) ?? '');
    }

    public function getAnchorTitle(): string
    {
        return (string) $this->getOwner()->AnchorName;
    }
}
