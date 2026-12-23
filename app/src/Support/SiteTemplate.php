<?php

declare(strict_types=1);

namespace App\Support;

use SilverStripe\Config\Collections\MutableConfigCollectionInterface;
use SilverStripe\Core\Config\Config;
use SilverStripe\Model\ArrayData;
use SilverStripe\View\SSViewer;

/** Renders a theme template with the site themes, also in the CMS and in tasks, where other themes are active. */
final class SiteTemplate
{
    /** @param array<string,mixed> $data */
    public static function render(string $template, array $data): string
    {
        return Config::withConfig(static function (MutableConfigCollectionInterface $config) use ($template, $data): string {
            $config->set(SSViewer::class, 'theme_enabled', true);
            $config->set(SSViewer::class, 'source_file_comments', false);
            $previous = SSViewer::get_themes();
            SSViewer::set_themes((array) SSViewer::config()->uninherited('themes'));
            try {
                return (string) SSViewer::create($template)->process(ArrayData::create($data));
            } finally {
                SSViewer::set_themes($previous);
            }
        });
    }
}
