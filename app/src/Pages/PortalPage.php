<?php

declare(strict_types=1);

namespace App\Pages;

use Page;

/** The member area: map, own entry, downloads, fees. */
class PortalPage extends Page
{
    private static string $table_name = 'DG_PortalPage';

    private static string $singular_name = 'Mitgliederbereich';

    private static string $plural_name = 'Mitgliederbereiche';

    private static string $class_description = 'Schlaf-Orte, Mein Eintrag, Downloads, Beitrag (nur nach Login)';

    private static string $cms_icon_class = 'font-icon-torsos-all';
}
