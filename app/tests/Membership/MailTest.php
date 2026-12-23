<?php

declare(strict_types=1);

namespace App\Tests\Membership;

use App\Billing\Due;
use App\Billing\MandateService;
use App\Billing\SepaRun;
use App\Mail\MembershipMailer;
use App\Mail\QueuedMail;
use App\Membership\ChangeRequest;
use App\Membership\Resignation;
use App\Tests\Support;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\ORM\FieldType\DBDatetime;

/** Renders every mail once: a template error would otherwise only show up in the log. */
class MailTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testAllMails(): void
    {
        DBDatetime::set_mock_now('2026-12-23 12:00:00');
        Support::config();
        $host = Support::host(['LeavesOn' => '2027-06-30']);
        MandateService::create()->sign($host, Support::IBAN, 'E. B.');
        $host->write();
        $run = SepaRun::create(['CollectOn' => '2027-01-15']);
        $run->write();
        Due::create(['HostID' => $host->ID, 'Year' => 2027, 'AmountCents' => 1800, 'SepaRunID' => $run->ID])->write();
        $change = ChangeRequest::create(['HostID' => $host->ID, 'Payload' => '{"Phone":"1"}']);
        $change->write();
        $resignation = Resignation::create(['Number' => 5, 'Name' => 'Erika B.', 'Email' => 'raus@example.org']);
        $resignation->write();
        $mailer = MembershipMailer::create();
        $queued = static fn (string $kind, int $ref = 0): bool => $mailer->sendQueued(QueuedMail::create(['Kind' => $kind, 'HostID' => $host->ID, 'RefID' => $ref]));

        $mails = [
            'Adresse bestätigen' => fn (): bool => $mailer->confirmAddress($host, 'https://example.org/x'),
            (string) $host->Number => fn (): bool => $mailer->welcome($host),
            'gelöscht' => fn (): bool => $mailer->rejected($host),
            'ist ' . $host->Number . '.' => fn (): bool => $mailer->access($host),
            'bleibt wie bisher' => fn (): bool => $mailer->changeDecided($change),
            '30.06.2027' => fn (): bool => $mailer->resignationConfirmed($host),
            '15.01.2027' => fn (): bool => $queued(QueuedMail::DEBIT_NOTICE, (int) $run->ID),
            '/mitglieder/downloads' => fn (): bool => $queued(QueuedMail::EDITION),
        ];
        foreach ($mails as $needle => $send) {
            $needle = (string) $needle;
            $this->clearEmails();
            $this->assertTrue($send(), $needle);
            $mail = $this->findEmail($host->EmailPrivate);
            $this->assertStringContainsString($needle, $mail['Content']);
            $this->assertStringContainsString('Guten Tag Erika', $mail['Content']);
            $this->assertStringNotContainsString('{$', $mail['Content']);
        }
        $this->assertTrue($mailer->resignationReceived($resignation));
        $this->assertStringContainsString('Guten Tag Erika B.', $this->findEmail('raus@example.org')['Content']);
        $this->assertTrue($mailer->newApplication($host));
        $this->assertTrue($mailer->changeReceived($change));
    }
}
