<?php

declare(strict_types=1);

namespace App\Forms;

use SilverStripe\Control\Controller;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\FieldType\DBDatetime;

/**
 * Spam protection without third parties: a field people do not see (bots fill it) and a minimum time
 * between showing the form and sending it (the time is kept in the session, set by SpamTrapExtension).
 */
class SpamTrapField extends TextField
{
    public const SESSION_SHOWN_AT = 'DG_FormShownAt';
    public const MIN_SECONDS = 3;

    public function __construct()
    {
        parent::__construct('Website', 'Dieses Feld bitte leer lassen');
        $this->addExtraClass('visually-hidden');
        $this->setAttribute('tabindex', '-1');
        $this->setAttribute('autocomplete', 'off');
    }

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        $shownAt = (int) Controller::curr()?->getRequest()->getSession()->get(self::SESSION_SHOWN_AT);
        $tooFast = $shownAt === 0 || DBDatetime::now()->getTimestamp() - $shownAt < self::MIN_SECONDS;
        if ($tooFast || trim((string) $this->getValue()) !== '') {
            $result->addError('Ihre Nachricht konnte nicht gesendet werden. Bitte warten Sie einen Moment und senden Sie sie erneut.');
        }

        return $result;
    }
}
