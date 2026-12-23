<?php

declare(strict_types=1);

namespace App\Elements;

use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextareaField;
use YouWillLikeIT\Elements\Elements\ElementBase;

/**
 * Fees from the settings, so page and application form always show the same amounts.
 *
 * @property string $Content
 * @property string $Footnote
 */
class ElementFeeTable extends ElementBase
{
    private static string $table_name = 'DG_ElementFeeTable';

    private static string $singular_name = 'Beitragstabelle';

    private static string $plural_name = 'Beitragstabellen';

    private static string $class_description = 'Jahresbeiträge und Aufnahmegebühr aus den Einstellungen';

    private static string $icon = 'font-icon-credit-card';

    private static bool $inline_editable = false;

    private static array $db = ['Content' => 'HTMLText', 'Footnote' => 'Text'];

    public function getType(): string
    {
        return static::config()->get('singular_name');
    }

    public function getCMSFields(): FieldList
    {
        $this->beforeUpdateCMSFields(static function (FieldList $fields): void {
            $fields->replaceField('Content', HTMLEditorField::create('Content', 'Text')->setRows(5));
            $fields->replaceField('Footnote', TextareaField::create('Footnote', 'Hinweis unter der Tabelle')->setRows(2)->setDescription('{aufnahme} wird durch die Aufnahmegebühr ersetzt.'));
            $fields->addFieldToTab('Root.Main', LiteralField::create('FeeHelp', '<p class="alert alert-info">Die Beträge ändern Sie unter Einstellungen > Beiträge.</p>'));
        });

        return parent::getCMSFields();
    }

    public function getFootnoteText(): string
    {
        return str_replace('{aufnahme}', \SilverStripe\SiteConfig\SiteConfig::current_site_config()->getFeeJoining(), (string) $this->Footnote);
    }

    public function getSummary(): string
    {
        return 'Beiträge aus den Einstellungen';
    }
}
