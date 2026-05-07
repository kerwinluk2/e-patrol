<?php

namespace App\Enums;

enum RouteStatus: string
{
    case NOT_STARTED = 'NOT_STARTED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case COMPLETED_OK = 'COMPLETED_OK';
    case COMPLETED_LATE = 'COMPLETED_LATE';
    case FAILED_SEQUENCE = 'FAILED_SEQUENCE';
    case FAILED_MISSED_POINT = 'FAILED_MISSED_POINT';
}