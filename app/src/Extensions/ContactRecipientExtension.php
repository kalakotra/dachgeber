<?php

declare(strict_types=1);

namespace App\Extensions;

use SilverStripe\Control\Email\Email;
use SilverStripe\Core\Extension;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * A form recipient left at Email.admin_email (as seeded) is replaced by the operator address from the settings.
 */
class ContactRecipientExtension extends Extension
{
    protected function updateEmail(Email $email, $recipient, $emailData): void
    {
        $operator = trim((string) SiteConfig::current_site_config()->OperatorEmail);
        if ($operator !== '' && $recipient->EmailAddress === Email::config()->get('admin_email')) {
            $email->setTo($operator);
        }
    }
}
