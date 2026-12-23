<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Forms\SpamTrapField;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\ORM\FieldType\DBDatetime;

/** Adds the spam trap to every user form (contact form). */
class SpamTrapExtension extends Extension
{
    protected function updateFormFields(FieldList $fields): void
    {
        $request = Controller::curr()?->getRequest();
        // The first view counts, so a re-shown form with errors does not restart the clock.
        if ($request?->isGET() && !$request->getSession()->get(SpamTrapField::SESSION_SHOWN_AT)) {
            $request->getSession()->set(SpamTrapField::SESSION_SHOWN_AT, DBDatetime::now()->getTimestamp());
        }
        $fields->push(SpamTrapField::create());
    }
}
