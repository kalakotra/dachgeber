<?php

declare(strict_types=1);

namespace App\Directory;

use App\Documents\PdfRenderer;
use App\Mail\QueuedMail;
use App\Membership\Host;
use App\Membership\HostFeature;
use App\Support\Countries;
use SilverStripe\Assets\File;
use SilverStripe\Assets\Folder;
use SilverStripe\Assets\Storage\AssetStore;
use SilverStripe\Core\Environment;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\InheritedPermissions;
use SilverStripe\Security\Permission;
use SilverStripe\Versioned\Versioned;

/** Makes the files of an edition. They are never published, so nobody gets them by their asset URL. */
class EditionBuilder
{
    use Injectable;

    public function build(Edition $edition): Edition
    {
        Environment::increaseTimeLimitTo(900);
        Environment::increaseMemoryLimitTo('1024M');
        $title = 'DACHGEBER ' . $edition->Title;
        $geo = GeoFiles::create();
        $slug = 'dachgeber-' . (preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $edition->Title)) ?: 'ausgabe');
        $files = [
            'Pdf' => [$slug . '.pdf', $this->pdf($title)],
            'Gpx' => [$slug . '.gpx', $geo->gpx($title)],
            'Kmz' => [$slug . '.kmz', $geo->kmz($title)],
        ];
        Versioned::withVersionedMode(function () use ($edition, $files): void {
            Versioned::set_stage(Versioned::DRAFT);
            $folder = $this->folder();
            foreach ($files as $relation => [$name, $content]) {
                $file = $edition->$relation()->exists() ? $edition->$relation() : File::create();
                $file->ParentID = $folder->ID;
                $file->setFromString($content, 'Ausgaben/' . $name, null, null, ['visibility' => AssetStore::VISIBILITY_PROTECTED, 'conflict' => AssetStore::CONFLICT_OVERWRITE]);
                $file->Title = $name;
                $file->write();
                $edition->{$relation . 'ID'} = $file->ID;
            }
        });
        $edition->BuiltAt = DBDatetime::now()->getValue();
        $edition->Entries = Host::listed()->count();
        $edition->write();

        return $edition;
    }

    /** @return int queued mails */
    public function announce(Edition $edition): int
    {
        $count = 0;
        foreach (Host::listed()->filter(['HostOnly' => false, 'EmailPrivate:not' => ['', null]]) as $host) {
            if ($host->hasDirectoryAccess() && QueuedMail::push(QueuedMail::EDITION, $host, (int) $edition->ID)) {
                $count++;
            }
        }

        return $count;
    }

    private function pdf(string $title): string
    {
        $chunks = [];
        $current = null;
        $entries = [];
        $flush = static function () use (&$chunks, &$current, &$entries): void {
            if ($entries !== []) {
                foreach (array_chunk($entries, 150) as $index => $part) {
                    $chunks[] = ['App/Documents/DirectoryRegion', [
                        'Heading' => $index === 0 ? $current : '',
                        'Entries' => ArrayList::create($part),
                    ]];
                }
            }
            $entries = [];
        };
        // Germany by the first digit of the postal code, then the other countries by name.
        $hosts = Host::listed()->filter('Country', 'DE')->sort(['PostalCode' => 'ASC', 'Surname' => 'ASC']);
        foreach ($hosts as $host) {
            $first = substr((string) $host->PostalCode, 0, 1);
            $heading = 'Postleitzahlen ' . ($first === '' ? 'fehlen' : $first . 'xxxx');
            if ($heading !== $current) {
                $flush();
                $current = $heading;
            }
            $entries[] = $this->entry($host);
        }
        $abroad = Host::listed()->exclude('Country', 'DE')->sort(['PostalCode' => 'ASC', 'Surname' => 'ASC'])->toArray();
        usort($abroad, static fn (Host $a, Host $b): int => strcoll(Countries::name($a->Country), Countries::name($b->Country)));
        foreach ($abroad as $host) {
            $heading = Countries::name($host->Country);
            if ($heading !== $current) {
                $flush();
                $current = $heading;
            }
            $entries[] = $this->entry($host);
        }
        $flush();

        $legend = ArrayList::create();
        foreach (HostFeature::options() as $code => $label) {
            $legend->push(ArrayData::create(['Short' => HostFeature::abbreviation($code), 'Label' => $label]));
        }

        return PdfRenderer::create()->renderDirectory($title, ['App/Documents/DirectoryCover', ['Title' => $title, 'Legend' => $legend, 'Count' => Host::listed()->count()]], $chunks);
    }

    private function entry(Host $host): ArrayData
    {
        return ArrayData::create([
            'Place' => $host->PostalCode . ' ' . $host->getPlaceName(),
            'Name' => $host->getFullName(),
            'Street' => $host->Street,
            'Contact' => implode(', ', array_filter([$host->Phone, $host->Mobile, $host->EmailPublic])),
            'Places' => 'H:' . (int) $host->PlacesHouse . ' G:' . (int) $host->PlacesGarden,
            'Short' => $host->getFeatureAbbreviations(),
            'Notes' => (string) $host->Notes,
            'IsHostOnly' => (bool) $host->HostOnly,
            'Number' => (int) $host->Number,
        ]);
    }

    private function folder(): Folder
    {
        $folder = Folder::find_or_make('Ausgaben');
        if ($folder->CanViewType !== InheritedPermissions::ONLY_THESE_USERS) {
            $folder->CanViewType = InheritedPermissions::ONLY_THESE_USERS;
            $folder->write();
            $folder->ViewerGroups()->addMany(Permission::get_groups_by_permission('ADMIN')->column('ID'));
        }

        return $folder;
    }
}
