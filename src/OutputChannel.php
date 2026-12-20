<?php

declare(strict_types=1);

namespace GouveaTech\Console;

enum OutputChannel: string
{
    case STDOUT = 'stdout';
    case STDERR = 'stderr';
}
