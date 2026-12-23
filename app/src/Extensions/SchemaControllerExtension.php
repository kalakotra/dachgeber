<?php

declare(strict_types=1);

namespace App\Extensions;

use DorsetDigital\SchemaManager\Extension\SchemaControllerExtension as BaseSchemaControllerExtension;
use SilverStripe\CMS\Model\SiteTree;

/**
 * A form block initialises its own page-like controller while the page renders. That must not empty the schema
 * collected for the real page. Replaces the vendor extension through Injector (see seo.yml).
 */
class SchemaControllerExtension extends BaseSchemaControllerExtension
{
    public function onBeforeInit(): void
    {
        if ($this->owner->data() instanceof SiteTree) {
            parent::onBeforeInit();
        }
    }
}
