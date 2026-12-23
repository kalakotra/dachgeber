<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Mail\QueuedMail;
use App\Membership\MembershipService;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;

/** Cron, once a day. */
class MembershipDailyTask extends BuildTask
{
    protected static string $commandName = 'membership-daily';

    protected string $title = 'Tägliche Mitgliederpflege';

    protected static string $description = 'Vollzieht fällige Austritte und löscht nicht bestätigte Anmeldungen nach 14 Tagen.';

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $done = MembershipService::create()->daily();
        $old = date('Y-m-d H:i:s', DBDatetime::now()->getTimestamp() - 90 * 86400);
        foreach (QueuedMail::get()->filter('SentAt:LessThan', $old) as $mail) {
            $mail->delete();
        }
        $output->writeln(sprintf('%d Austritte vollzogen, %d nicht bestätigte Anmeldungen gelöscht.', $done['left'], $done['expired']));

        return Command::SUCCESS;
    }
}
