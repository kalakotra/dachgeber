<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Import\HostImporter;
use LogicException;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/** Same import as in the CMS, for large files. */
class ImportMembersTask extends BuildTask
{
    protected static string $commandName = 'import-members';

    protected string $title = 'Mitglieder aus CSV importieren';

    protected static string $description = 'Prüft die Datei; erst mit --write wird gespeichert.';

    /** Reads a path on the server, so not from the browser. */
    private static bool $can_run_in_browser = false;

    public function getOptions(): array
    {
        return [
            new InputOption('file', null, InputOption::VALUE_REQUIRED, 'Pfad zur CSV-Datei'),
            new InputOption('write', null, InputOption::VALUE_NONE, 'Wirklich speichern'),
            new InputOption('update', null, InputOption::VALUE_NONE, 'Vorhandene DG-Nummern aktualisieren'),
            new InputOption('show', null, InputOption::VALUE_NONE, 'Einwilligung liegt vor: Einträge im Mitgliederbereich zeigen'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $path = (string) $input->getOption('file');
        if ($path === '' || !is_file($path)) {
            $output->writeln('Bitte eine vorhandene Datei angeben: --file=/pfad/mitglieder.csv');

            return Command::INVALID;
        }
        $write = (bool) $input->getOption('write');
        try {
            $report = HostImporter::create()->run((string) file_get_contents($path), (bool) $input->getOption('update'), (bool) $input->getOption('show'), !$write);
        } catch (LogicException $e) {
            $output->writeln($e->getMessage());

            return Command::FAILURE;
        }
        $output->writeln($report->text());
        if (!$write) {
            $output->writeln('Nur geprüft. Zum Speichern --write anhängen.');
        }

        return Command::SUCCESS;
    }
}
