<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Mail\QueuedMail;
use App\Membership\Host;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/** After the import, by hand and in portions. */
class InviteMembersTask extends BuildTask
{
    protected static string $commandName = 'invite-members';

    protected string $title = 'Importierte Mitglieder einladen';

    protected static string $description = 'Stellt Zugangslinks für Mitglieder ohne Konto bereit, höchstens --limit pro Lauf. Versand mit „send-mails“.';

    public function getOptions(): array
    {
        return [new InputOption('limit', null, InputOption::VALUE_REQUIRED, 'Höchstzahl pro Lauf', '200')];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $count = 0;
        $hosts = Host::get()->filter(['Status' => 'active', 'MemberID' => 0, 'InvitedAt' => null])
            ->filterAny(['EmailPrivate:not' => ['', null], 'EmailPublic:not' => ['', null]])->sort('Number')->limit(max(1, (int) $input->getOption('limit')));
        foreach ($hosts->toArray() as $host) {
            if ($host->isCurrent() && QueuedMail::push(QueuedMail::INVITE, $host)) {
                $host->InvitedAt = DBDatetime::now()->getValue();
                $host->write();
                $count++;
            }
        }
        $output->writeln(sprintf('%d Einladungen stehen bereit.', $count));

        return Command::SUCCESS;
    }
}
