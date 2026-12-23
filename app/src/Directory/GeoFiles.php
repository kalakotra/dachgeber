<?php

declare(strict_types=1);

namespace App\Directory;

use App\Membership\Host;
use RuntimeException;
use SilverStripe\Core\Injector\Injectable;
use XMLWriter;
use ZipArchive;

/** All places as GPX (bike computers) and KMZ (Google Earth, phone apps). */
class GeoFiles
{
    use Injectable;

    public function gpx(string $title): string
    {
        $xml = $this->start();
        $xml->startElement('gpx');
        $xml->writeAttribute('version', '1.1');
        $xml->writeAttribute('creator', 'DACHGEBER');
        $xml->writeAttribute('xmlns', 'http://www.topografix.com/GPX/1/1');
        $xml->startElement('metadata');
        $xml->writeElement('name', $title);
        $xml->endElement();
        foreach ($this->hosts() as $host) {
            $xml->startElement('wpt');
            $xml->writeAttribute('lat', $this->number($host->Latitude));
            $xml->writeAttribute('lon', $this->number($host->Longitude));
            $xml->writeElement('name', $this->name($host));
            $xml->writeElement('desc', $this->description($host));
            $xml->writeElement('sym', 'Lodging');
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    public function kmz(string $title): string
    {
        $xml = $this->start();
        $xml->startElement('kml');
        $xml->writeAttribute('xmlns', 'http://www.opengis.net/kml/2.2');
        $xml->startElement('Document');
        $xml->writeElement('name', $title);
        foreach ($this->hosts() as $host) {
            $xml->startElement('Placemark');
            $xml->writeElement('name', $this->name($host));
            $xml->writeElement('description', $this->description($host));
            $xml->startElement('Point');
            $xml->writeElement('coordinates', $this->number($host->Longitude) . ',' . $this->number($host->Latitude) . ',0');
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        $path = tempnam(TEMP_PATH, 'kmz');
        $zip = new ZipArchive();
        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('KMZ-Datei konnte nicht erstellt werden.');
        }
        $zip->addFromString('doc.kml', $xml->outputMemory());
        $zip->close();
        $content = (string) file_get_contents($path);
        unlink($path);

        return $content;
    }

    /** @return iterable<Host> */
    private function hosts(): iterable
    {
        return Host::located(Host::listed())->sort(['Country' => 'ASC', 'PostalCode' => 'ASC', 'ID' => 'ASC']);
    }

    private function start(): XMLWriter
    {
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');

        return $xml;
    }

    private function name(Host $host): string
    {
        return trim($host->PostalCode . ' ' . $host->City) . ', ' . $host->getFullName();
    }

    private function description(Host $host): string
    {
        return implode("\n", array_filter([
            $host->Street . ', ' . $host->PostalCode . ' ' . $host->City,
            implode(', ', array_filter([$host->Phone, $host->Mobile])),
            $host->EmailPublic,
            $host->getBeds(),
            $host->getFeatureText(),
            $host->Notes,
            'DG-Nr. ' . $host->Number,
        ]));
    }

    private function number(mixed $value): string
    {
        return number_format((float) $value, 6, '.', '');
    }
}
