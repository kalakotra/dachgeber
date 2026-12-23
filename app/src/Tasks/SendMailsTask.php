<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Mail\MembershipMailer;
use App\Mail\QueuedMail;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/** Cron, every five minutes. */
class SendMailsTask extends BuildTask
{
    protected static string $commandName = 'send-mails';

    protected string $title = 'Wartende E-Mails senden';

    protected static string $description = 'Ankündigungen, Einladungen und Hinweise auf neue Ausgaben, höchstens --limit pro Lauf.';

    public function getOptions(): array
    {
        return [new InputOption('limit', null, InputOption::VALUE_REQUIRED, 'Höchstzahl pro Lauf', '100')];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $sent = $failed = 0;
        $mails = QueuedMail::get()->filter(['SentAt' => null, 'Attempts:LessThan' => QueuedMail::MAX_ATTEMPTS])->sort('ID')->limit(max(1, (int) $input->getOption('limit')));
        foreach ($mails->toArray() as $mail) {
            // Counted first: a crash must not send the same mail over and over.
            $mail->Attempts = (int) $mail->Attempts + 1;
            $mail->write();
            if (MembershipMailer::create()->sendQueued($mail)) {
                $mail->SentAt = DBDatetime::now()->getValue();
                $mail->write();
                $sent++;
            } else {
                $failed++;
            }
        }
        $output->writeln(sprintf('%d gesendet, %d fehlgeschlagen.', $sent, $failed));

        return Command::SUCCESS;
    }
}
