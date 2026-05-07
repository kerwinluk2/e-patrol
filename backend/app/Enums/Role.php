<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'ADMIN';
    case TENANT_ADMIN = 'TENANT_ADMIN';
    case PATROLLER = 'PATROLLER';
    case SUPERVISOR = 'SUPERVISOR';
}