<?php

declare(strict_types=1);

namespace App\Enum;

enum UserRole: string
{
    case JOBSEEKER = 'ROLE_JOBSEEKER';
    case EMPLOYER = 'ROLE_EMPLOYER';
}
