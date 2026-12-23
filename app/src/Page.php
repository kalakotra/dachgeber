<?php

declare(strict_types=1);

use App\Pages\LegalPage;
use App\Pages\PortalPage;
use App\Pages\RegistrationPage;
use App\Pages\AccessPage;
use App\Pages\ResignationPage;
use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * @property string $MetaTitle
 * @property bool $NoIndex
 * @property string $FooterGroup
 * @property bool $ShowSectionNav
 * @method Image OGImage()
 */
class Page extends SiteTree
{
    private static string $table_name = 'Page';

    private static array $db = [
        'MetaTitle' => 'Varchar(70)',
        'NoIndex' => 'Boolean',
        'FooterGroup' => "Enum('none,mitgliedschaft,projekt,rechtliches','none')",
        'ShowSectionNav' => 'Boolean',
    ];

    private static array $has_one = ['OGImage' => Image::class];

    private static array $owns = ['OGImage'];

    public function getCMSFields()
    {
        $this->beforeUpdateCMSFields(function (FieldList $fields): void {
            $fields->addFieldsToTab('Root.SEO', [
                TextField::create('MetaTitle', 'Meta-Titel')->setMaxLength(60)
                    ->setDescription('Höchstens 60 Zeichen. Leer: Seitentitel und Website-Titel.'),
                UploadField::create('OGImage', 'Bild für soziale Netzwerke')->setAllowedFileCategories('image/supported')->setFolderName('SEO')
                    ->setDescription('1200 × 630 px. Leer: Standardbild aus den Einstellungen.'),
                CheckboxField::create('NoIndex', 'Nicht in Suchmaschinen anzeigen (noindex)'),
            ]);
            $fields->addFieldsToTab('Root.Main', [
                DropdownField::create('FooterGroup', 'Im Seitenfuß anzeigen', [
                    'none' => 'Nicht anzeigen', 'mitgliedschaft' => 'Spalte „Mitgliedschaft“', 'projekt' => 'Spalte „Projekt“', 'rechtliches' => 'Spalte „Rechtliches“',
                ]),
                CheckboxField::create('ShowSectionNav', 'Inhaltsverzeichnis aus den Überschriften der Blöcke zeigen'),
            ], 'MetaDescription');
        });

        return parent::getCMSFields();
    }

    public function getSeoTitle(): string
    {
        return trim((string) $this->MetaTitle) ?: $this->Title . ', ' . SiteConfig::current_site_config()->Title;
    }

    public function getCanonicalURL(): string
    {
        return (string) $this->AbsoluteLink();
    }

    /** True if the page is built from blocks, which then own the layout (full width). */
    public function getUsesBlocks(): bool
    {
        return !$this instanceof LegalPage && !$this instanceof PortalPage && !$this instanceof RegistrationPage
            && !$this instanceof AccessPage && !$this instanceof ResignationPage
            && $this->hasMethod('ElementalArea') && $this->ElementalArea()->Elements()->exists();
    }

    /** @return ArrayList<ArrayData> blocks with a heading, except the hero */
    public function getSectionNav(): ArrayList
    {
        $list = ArrayList::create();
        if ($this->ShowSectionNav && $this->getUsesBlocks()) {
            foreach ($this->ElementalArea()->ElementControllers() as $controller) {
                $element = $controller->getElement();
                if ($element->ShowTitle && $element->Title && !$element instanceof \YouWillLikeIT\Elements\Elements\ElementHero) {
                    $list->push(ArrayData::create(['Title' => $element->Title, 'Link' => $this->Link() . '#' . $element->getAnchor()]));
                }
            }
        }

        return $list;
    }

    public function alterCanIncludeInGoogleSitemap(bool $can): bool
    {
        return $can && !$this->NoIndex;
    }
}
