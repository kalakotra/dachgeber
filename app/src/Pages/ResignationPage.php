<?php

declare(strict_types=1);

namespace App\Pages;

use Page;

/** „Austritt“: works without login. */
class ResignationPage extends Page
{
    private static string $table_name = 'DG_ResignationPage';

    private static string $singular_name = 'Austritt';

    private static string $plural_name = 'Austritte';

    private static string $class_description = 'Formular für den Austritt, ohne Login';

    private static string $cms_icon_class = 'font-icon-logout';
}
