<?php

namespace App\Enums;

enum PointStatus: string
{
    case ON_TIME = 'ON_TIME';
    case LATE = 'LATE';
    case INVALID_SEQUENCE = 'INVALID_SEQUENCE';
    case SKIPPED_WITH_REASON = 'SKIPPED_WITH_REASON';
    case MISSED = 'MISSED';
    case INVALID = 'INVALID';
}