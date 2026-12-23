<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Directory\Edition;
use App\Directory\EditionBuilder;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/** Same as the button in the CMS, without its time limit. */
class BuildEditionTask extends BuildTask
{
    protected static string $commandName = 'build-edition';

    protected string $title = 'Ausgabe erstellen';

    protected static string $description = 'Erstellt PDF, GPX und KMZ (--name=2027-1).';

    public function getOptions(): array
    {
        return [new InputOption('name', null, InputOption::VALUE_REQUIRED, 'Name der Ausgabe, zum Beispiel 2027-1')];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $name = trim((string) $input->getOption('name'));
        if ($name === '') {
            $output->writeln('Bitte einen Namen angeben: --name=2027-1');

            return Command::INVALID;
        }
        $edition = Edition::get()->filter('Title', $name)->first() ?? Edition::create(['Title' => $name]);
        EditionBuilder::create()->build($edition);
        $output->writeln(sprintf('Ausgabe %s mit %d Einträgen erstellt.', $name, $edition->Entries));

        return Command::SUCCESS;
    }
}
