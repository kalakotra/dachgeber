<?php

declare(strict_types=1);

namespace App\Extensions;

use DorsetDigital\SchemaManager\Control\SchemaIDs;
use DorsetDigital\SchemaManager\Model\Schema\BreadcrumbListSchema;
use SilverStripe\Control\Director;
use SilverStripe\Core\Extension;

/** The module builds breadcrumbs from the page tree only, which has no „Startseite“ above top-level pages. */
class PageSchemaExtension extends Extension
{
    protected function updateSchemaManagerEntities(array &$entities): void
    {
        $page = $this->getOwner();
        if ((int) $page->ParentID === 0 && $page->URLSegment !== 'home') {
            $breadcrumb = BreadcrumbListSchema::create((string) $page->ID)
                ->addItem(_t('App\\Breadcrumbs.Home', 'Startseite'), SchemaIDs::publicURL(Director::absoluteBaseURL()))
                ->addItem((string) ($page->MenuTitle ?: $page->Title), SchemaIDs::pageURL($page));
            $breadcrumb->update(['@id' => SchemaIDs::breadcrumb($page)]);
            $entities[] = $breadcrumb;
        }
    }
}
