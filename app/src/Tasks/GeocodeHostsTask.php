<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Directory\Geocoder;
use App\Membership\Host;
use App\Membership\HostStatus;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/** Cron, every hour; also after an import. One address per second, as the map service asks for. */
class GeocodeHostsTask extends BuildTask
{
    protected static string $commandName = 'geocode-hosts';

    protected string $title = 'Fehlende Koordinaten ermitteln';

    protected static string $description = 'Setzt den Kartenpunkt für Mitglieder ohne Koordinaten aus der Adresse, höchstens --limit pro Lauf.';

    public function getOptions(): array
    {
        return [new InputOption('limit', null, InputOption::VALUE_REQUIRED, 'Höchstzahl pro Lauf', '200')];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        Environment::increaseTimeLimitTo(3600);
        $geocoder = Injector::inst()->get(Geocoder::class);
        $found = 0;
        $hosts = Host::get()->filter('Status', [HostStatus::Active->value, HostStatus::Pending->value])
            ->where('("DG_Host"."Latitude" = 0 OR "DG_Host"."Latitude" IS NULL) AND ("DG_Host"."Longitude" = 0 OR "DG_Host"."Longitude" IS NULL)')
            ->sort('LastEdited')->limit(max(1, (int) $input->getOption('limit')))->toArray();
        foreach ($hosts as $host) {
            $point = $geocoder->locate((string) $host->Street, (string) $host->PostalCode, (string) $host->City, (string) $host->Country)
                ?? $geocoder->locate('', (string) $host->PostalCode, (string) $host->City, (string) $host->Country);
            if ($point !== null) {
                $host->Latitude = $point['lat'];
                $host->Longitude = $point['lon'];
                $found++;
            } else {
                $output->writeln(sprintf('Nicht gefunden: DG-Nr. %d, %s %s', $host->Number, $host->PostalCode, $host->City));
            }
            // Also touches entries without a result, so they go to the end of the queue.
            $host->write(false, false, true);
        }
        $output->writeln(sprintf('%d von %d Punkten gesetzt.', $found, count($hosts)));

        return Command::SUCCESS;
    }
}
