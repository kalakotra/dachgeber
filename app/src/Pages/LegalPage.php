<?php

declare(strict_types=1);

namespace App\Pages;

use Page;

/** Legal texts: plain content field, no blocks. */
class LegalPage extends Page
{
    private static string $table_name = 'DG_LegalPage';

    private static string $singular_name = 'Rechtstext';

    private static string $plural_name = 'Rechtstexte';

    private static string $class_description = 'Impressum, Datenschutz';
}
