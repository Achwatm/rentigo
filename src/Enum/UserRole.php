<?php

declare(strict_types=1);

namespace App\Enum;

enum UserRole: string
{
    case USER     = 'ROLE_USER';
    case EMPLOYEE = 'ROLE_EMPLOYEE';
    case MANAGER  = 'ROLE_MANAGER';
    case ADMIN    = 'ROLE_ADMIN';
}
