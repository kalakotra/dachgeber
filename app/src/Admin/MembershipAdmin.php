<?php

declare(strict_types=1);

namespace App\Admin;

use App\Billing\Due;
use App\Billing\SepaRun;
use App\Directory\Edition;
use App\Import\ImportRun;
use App\Membership\ChangeRequest;
use App\Membership\Host;
use App\Membership\HostStatus;
use App\Membership\Resignation;
use SilverStripe\Admin\ModelAdmin;
use SilverStripe\Forms\GridField\GridFieldAddNewButton;
use SilverStripe\Forms\GridField\GridFieldConfig;
use SilverStripe\Forms\GridField\GridFieldDetailForm;
use SilverStripe\Forms\GridField\GridFieldExportButton;
use SilverStripe\Forms\GridField\GridFieldPrintButton;

/** Everything about the membership in one place. */
class MembershipAdmin extends ModelAdmin
{
    private static string $url_segment = 'dachgeber';

    private static string $menu_title = 'Mitglieder';

    private static string $menu_icon_class = 'font-icon-torsos-all';

    private static float $menu_priority = 5;

    private static array $managed_models = [
        'neu' => ['title' => 'Neue Anmeldungen', 'dataClass' => Host::class],
        'mitglieder' => ['title' => 'Mitglieder', 'dataClass' => Host::class],
        'rueckmeldungen' => ['title' => 'Rückmeldungen', 'dataClass' => ChangeRequest::class],
        'austritte' => ['title' => 'Austritte', 'dataClass' => Resignation::class],
        'beitraege' => ['title' => 'Beiträge', 'dataClass' => Due::class],
        'lastschriften' => ['title' => 'Lastschriften', 'dataClass' => SepaRun::class],
        'ausgaben' => ['title' => 'Ausgaben', 'dataClass' => Edition::class],
        'import' => ['title' => 'Import', 'dataClass' => ImportRun::class],
    ];

    /** The generic CSV upload would bypass all checks; see ImportRun. */
    public $showImportForm = false;

    public function getList()
    {
        $list = parent::getList();
        if ($this->modelTab === 'neu') {
            return $list->filter('Status', [HostStatus::Unconfirmed->value, HostStatus::Pending->value]);
        }

        return $this->modelTab === 'mitglieder' ? $list->exclude('Status', [HostStatus::Unconfirmed->value, HostStatus::Pending->value]) : $list;
    }

    protected function getGridFieldConfig(): GridFieldConfig
    {
        $config = parent::getGridFieldConfig();
        $detail = $config->getComponentByType(GridFieldDetailForm::class);
        $detail?->setItemRequestClass(MembershipItemRequest::class);
        $config->removeComponentsByType(GridFieldPrintButton::class);
        if (in_array($this->modelTab, ['rueckmeldungen', 'austritte', 'beitraege', 'neu'], true)) {
            $config->removeComponentsByType(GridFieldAddNewButton::class);
        }
        if (!in_array($this->modelTab, ['mitglieder', 'beitraege'], true)) {
            $config->removeComponentsByType(GridFieldExportButton::class);
        }

        return $config;
    }

    public function getExportFields()
    {
        return match ($this->modelClass) {
            Host::class => [
                'Number' => 'DG-Nr', 'Salutation' => 'Anrede', 'FirstName' => 'Vorname', 'Surname' => 'Nachname', 'Street' => 'Straße', 'PostalCode' => 'PLZ',
                'City' => 'Ort', 'District' => 'Ortsteil', 'Region' => 'Bundesland', 'Country' => 'Land', 'EmailPublic' => 'E-Mail 1', 'EmailPrivate' => 'E-Mail 2',
                'Phone' => 'Tel 1', 'Mobile' => 'Tel 2', 'Latitude' => 'Breite', 'Longitude' => 'Länge', 'PlacesHouse' => 'Haus', 'PlacesGarden' => 'Garten',
                'FeatureAbbreviations' => 'Ausstattung', 'Notes' => 'Anmerkungen', 'AdfcNumber' => 'ADFC-Nr', 'TypeLabel' => 'Art', 'StatusLabel' => 'Zustand',
            ],
            Due::class => ['Host.Number' => 'DG-Nr', 'Host.FullName' => 'Name', 'Year' => 'Jahr', 'Label' => 'Beitrag', 'Amount' => 'Betrag', 'MethodLabel' => 'Zahlungsart', 'StatusLabel' => 'Status', 'PaidOn' => 'Bezahlt am'],
            default => parent::getExportFields(),
        };
    }
}
