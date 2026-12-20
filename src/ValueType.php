<?php

declare(strict_types=1);

namespace GouveaTech\Console;

enum ValueType: string
{
    case STRING = 'string';
    case INTEGER = 'integer';
    case FLOAT = 'float';
    case BOOLEAN = 'boolean';
}
