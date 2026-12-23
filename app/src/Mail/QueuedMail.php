<?php

declare(strict_types=1);

namespace App\Mail;

use App\Membership\Host;
use App\Membership\OperatorOnly;
use SilverStripe\ORM\DataObject;

/**
 * Mails to many members at once, sent in portions by the task „send-mails“ (cron). Only a reference is stored;
 * the text (with fresh login links) is made when the mail is sent.
 *
 * @property string $Kind
 * @property int $RefID
 * @property int $Attempts
 * @property string $SentAt
 * @method Host Host()
 */
class QueuedMail extends DataObject
{
    use OperatorOnly;

    public const DEBIT_NOTICE = 'debit_notice';
    public const INVITE = 'invite';
    public const EDITION = 'edition';
    public const MAX_ATTEMPTS = 3;

    private static string $table_name = 'DG_QueuedMail';

    private static array $db = [
        'Kind' => 'Varchar(20)',
        'RefID' => 'Int',
        'Attempts' => 'Int',
        'SentAt' => 'Datetime',
        'LastError' => 'Varchar(255)',
    ];

    private static array $has_one = ['Host' => Host::class];

    private static array $indexes = ['Waiting' => ['type' => 'index', 'columns' => ['SentAt', 'Attempts']]];

    public static function push(string $kind, Host $host, int $refId = 0): bool
    {
        $key = ['Kind' => $kind, 'HostID' => $host->ID, 'RefID' => $refId];
        if (static::get()->filter($key + ['SentAt' => null, 'Attempts:LessThan' => self::MAX_ATTEMPTS])->exists()) {
            return false;
        }
        static::create($key)->write();

        return true;
    }
}
