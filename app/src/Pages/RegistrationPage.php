<?php

declare(strict_types=1);

namespace App\Pages;

use Page;

/** „Mitglied werden“: the application form in five steps. */
class RegistrationPage extends Page
{
    private static string $table_name = 'DG_RegistrationPage';

    private static string $singular_name = 'Anmeldung';

    private static string $plural_name = 'Anmeldungen';

    private static string $class_description = 'Formular „Mitglied werden“';

    private static string $cms_icon_class = 'font-icon-torso';
}
