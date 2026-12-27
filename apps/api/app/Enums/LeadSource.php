<?php

declare(strict_types=1);

namespace App\Enums;

enum LeadSource: string
{
    case Form = 'form';
    case ContactPage = 'contact_page';
}
