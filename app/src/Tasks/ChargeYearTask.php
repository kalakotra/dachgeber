<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Billing\DueService;
use LogicException;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/** Once a year, by hand. */
class ChargeYearTask extends BuildTask
{
    protected static string $commandName = 'charge-year';

    protected string $title = 'Jahresbeiträge anlegen';

    protected static string $description = 'Legt für alle aktiven Mitglieder den Beitrag des Jahres an (--year=2028). Mehrfach möglich, nichts wird doppelt angelegt.';

    public function getOptions(): array
    {
        return [new InputOption('year', null, InputOption::VALUE_REQUIRED, 'Beitragsjahr')];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        try {
            $output->writeln(sprintf('%d Beiträge angelegt.', DueService::create()->chargeYear((int) $input->getOption('year'))));
        } catch (LogicException $e) {
            $output->writeln($e->getMessage());

            return Command::INVALID;
        }

        return Command::SUCCESS;
    }
}
