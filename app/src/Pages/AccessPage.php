<?php

declare(strict_types=1);

namespace App\Pages;

use Page;

/** „Rückmeldung“: explains how members change their entry and sends the first login. */
class AccessPage extends Page
{
    private static string $table_name = 'DG_AccessPage';

    private static string $singular_name = 'Rückmeldung und Zugang';

    private static string $plural_name = 'Rückmeldung und Zugang';

    private static string $class_description = 'Zugang für bestehende Mitglieder anfordern';

    private static string $cms_icon_class = 'font-icon-lock';
}
