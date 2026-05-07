<?php

namespace App\Enums;

enum SequenceMode: string
{
    case MANDATORY = 'MANDATORY';
    case OPTIONAL = 'OPTIONAL';
}