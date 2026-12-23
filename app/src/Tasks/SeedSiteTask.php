<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Extensions\SiteConfigExtension;
use DNADesign\Elemental\Models\BaseElement;
use DNADesign\ElementalUserForms\Model\ElementForm;
use Page;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\i18n\i18n;
use SilverStripe\Control\Email\Email;
use SilverStripe\Dev\BuildTask;
use SilverStripe\ErrorPage\ErrorPage;
use SilverStripe\LinkField\Models\SiteTreeLink;
use SilverStripe\RedirectedURLs\Model\RedirectedURL;
use SilverStripe\ORM\DB;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\PolyExecution\PolyOutput;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\UserForms\Model\EditableFormField\EditableEmailField;
use SilverStripe\UserForms\Model\EditableFormField\EditableFormStep;
use SilverStripe\UserForms\Model\EditableFormField\EditableTextField;
use SilverStripe\UserForms\Model\Recipient\EmailRecipient;
use SilverStripe\Versioned\Versioned;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Creates the initial site content. Safe to run repeatedly: existing pages and settings stay as they are;
 * blocks are only added to block pages that have none.
 */
class SeedSiteTask extends BuildTask
{
    protected static string $commandName = 'seed-site';

    protected string $title = 'Website-Inhalte anlegen';

    protected static string $description = 'Seiten, Inhaltsblöcke, Weiterleitungen und Grundeinstellungen.';

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        Versioned::withVersionedMode(function () use ($output): void {
            Versioned::set_stage(Versioned::DRAFT);
            $this->seedSettings();
            $this->seedPages();
            $this->seedErrorPages();
            $this->seedRedirects();
            $output->writeln('Inhalte angelegt. Bitte Gläubiger-ID eintragen und die Datenschutzerklärung prüfen lassen.');
        });

        return Command::SUCCESS;
    }

    private function seedSettings(): void
    {
        $config = SiteConfig::current_site_config();
        // The framework default is stored translated (e.g. „Deine Webseite“).
        $default = static fn () => _t(SiteConfig::class . '.SITENAMEDEFAULT', 'Your Site Name');
        if (in_array((string) $config->Title, ['', 'Your Site Name', $default(), i18n::with_locale('de_DE', $default)], true)) {
            $config->Title = 'DACHGEBER';
            $config->Tagline = '';
        }
        // Contact and bank data as published on the old site. The creditor ID is missing there.
        $values = [
            'OwnerName' => 'Wolfgang Reiche', 'Street' => 'Manteuffelstr. 60', 'PostalCode' => '28203', 'City' => 'Bremen', 'ContactPhone' => '0421 75890',
            'ContactEmail' => 'kontakt@dachgeber.info', 'OperatorEmail' => 'kontakt@dachgeber.info', 'FooterText' => 'Übernachtungsverzeichnis für Radreisende, seit 1987',
            'FeeStandardCents' => 1800, 'FeeAdfcCents' => 1200, 'FeeJoiningCents' => 300, 'CurrentFeeYear' => 2027,
            'BankHolder' => 'Wolfgang Reiche - DACHGEBER', 'BankIban' => 'DE45 2001 0020 0559 1012 00', 'BankBic' => 'PBNKDEFFXXX', 'BankName' => 'Postbank Hamburg',
            'ConsentRules' => SiteConfigExtension::CONSENT_RULES, 'ConsentData' => SiteConfigExtension::CONSENT_DATA, 'MapTileUrl' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            'SchemaOrganisationName' => 'DACHGEBER', 'SchemaOrganisationPhone' => '+49 421 75890', 'SchemaOrganisationEmail' => 'kontakt@dachgeber.info',
            'SchemaOrganisationStreetAddress' => 'Manteuffelstr. 60', 'SchemaOrganisationLocality' => 'Bremen', 'SchemaOrganisationPostalCode' => '28203', 'SchemaOrganisationCountry' => 'DE',
        ];
        foreach ($values as $field => $value) {
            if (!$config->$field) {
                $config->$field = $value;
            }
        }
        $config->write();
    }

    private function seedRedirects(): void
    {
        foreach (SeedContent::redirects() as $from => $segment) {
            $page = Page::get()->filter(['URLSegment' => $segment, 'ParentID' => 0])->first();
            if ($page === null || RedirectedURL::singleton()->findByFrom('/' . $from) !== null) {
                continue;
            }
            $redirect = RedirectedURL::create();
            $redirect->setFrom('/' . $from);
            $redirect->RedirectionType = 'Internal';
            $redirect->LinkToID = $page->ID;
            $redirect->RedirectCode = 301;
            $redirect->write();
        }
    }

    private function seedPages(): void
    {
        $pages = [];
        $new = [];
        $sort = 0;
        foreach (SeedContent::pages() as $segment => $data) {
            $sort++;
            $page = Page::get()->filter(['URLSegment' => $segment, 'ParentID' => 0])->first();
            if (!$page) {
                $class = $data['ClassName'] ?? Page::class;
                unset($data['ClassName']);
                $page = $class::create($data + [
                    'URLSegment' => $segment,
                    'Sort' => $sort,
                    'ShowInMenus' => false,
                    'ShowInSearch' => true,
                ]);
                $page->write();
                $new[$segment] = true;
            }
            $pages[$segment] = $page;
        }

        // Blocks come second: their buttons link to other pages.
        foreach ($pages as $segment => $page) {
            $blocks = SeedContent::blocks($segment);
            $addBlocks = $blocks !== [] && $page->hasMethod('ElementalArea')
                && !$page->ElementalArea()->Elements()->exists();
            if ($addBlocks) {
                DB::get_conn()->withTransaction(function () use ($page, $blocks, $pages): void {
                    foreach ($blocks as $block) {
                        $this->addBlock($page, $block, $pages);
                    }
                });
            }
            // Also finishes an interrupted run. A page someone has unpublished was published before and stays offline.
            if ($addBlocks || isset($new[$segment]) || $this->neverPublished($page)) {
                $page->publishRecursive();
            }
        }
    }

    /** True for a record left as a draft by an interrupted run, not one that someone has unpublished. */
    private function neverPublished(Page $page): bool
    {
        return !$page->isPublished()
            && !Versioned::get_all_versions(SiteTree::class, $page->ID)->filter('WasPublished', true)->exists();
    }

    /** Publishing also writes the static files (assets/error-404.html, error-500.html) that .htaccess serves. */
    private function seedErrorPages(): void
    {
        foreach (SeedContent::errorPages() as $code => $data) {
            $page = ErrorPage::get()->filter('ErrorCode', $code)->first();
            if (!$page) {
                $page = ErrorPage::create($data + [
                    'ErrorCode' => $code,
                    'NoIndex' => true,
                    'ShowInMenus' => false,
                    'ShowInSearch' => false,
                ]);
                $page->write();
                $page->publishSingle();
            } elseif ($page->isPublished()) {
                // Refreshes a missing or outdated static file.
                $page->writeStaticPage();
            } elseif ($this->neverPublished($page)) {
                $page->publishSingle();
            }
        }
    }

    /**
     * @param array<string,mixed> $block
     * @param array<string,Page> $pages
     */
    private function addBlock(Page $page, array $block, array $pages): void
    {
        $class = $block['class'];
        $items = $block['items'] ?? [];
        $links = $block['links'] ?? [];
        unset($block['class'], $block['items'], $block['links']);

        /** @var BaseElement $element */
        $element = $class::create($block + ['ShowTitle' => true]);
        $element->ParentID = $page->ElementalAreaID;
        $element->write();

        if ($element instanceof ElementForm) {
            $this->addContactFields($element);
        }
        foreach ($items as $index => $item) {
            $record = $element->Items()->newObject();
            $record->update($item + ['Sort' => $index + 1]);
            $record->ParentID = $element->ID;
            $record->write();
        }
        foreach ($links as $index => [$segment, $label]) {
            SiteTreeLink::create([
                'PageID' => $pages[$segment]->ID,
                'LinkText' => $label,
                'OwnerID' => $element->ID,
                'OwnerClass' => $element->ClassName,
                'OwnerRelation' => 'CTALinks',
                'Sort' => $index + 1,
            ])->write();
        }
        $element->publishRecursive();
    }

    private function addContactFields(ElementForm $form): void
    {
        $fields = [
            [EditableFormStep::class, ['Title' => 'Ihre Nachricht']],
            [EditableTextField::class, ['Title' => 'Name', 'Required' => true]],
            [EditableEmailField::class, ['Title' => 'E-Mail', 'Required' => true]],
            [EditableTextField::class, ['Title' => 'Nachricht', 'Required' => true, 'Rows' => 6]],
        ];
        $emailFieldId = 0;
        foreach ($fields as $index => [$class, $data]) {
            $field = $class::create($data + ['Sort' => $index + 1]);
            $field->ParentID = $form->ID;
            $field->ParentClass = $form->ClassName;
            $field->write();
            $field->publishRecursive();
            if ($class === EditableEmailField::class) {
                $emailFieldId = $field->ID;
            }
        }
        $admin = (string) Email::config()->get('admin_email');
        EmailRecipient::create([
            'FormID' => $form->ID,
            'FormClass' => $form->ClassName,
            'EmailAddress' => $admin,
            'EmailFrom' => $admin,
            'EmailSubject' => 'Neue Kontaktanfrage',
            'EmailBody' => 'Neue Nachricht über das Kontaktformular.',
            'SendEmailFromFieldID' => $emailFieldId,
        ])->write();
    }
}
