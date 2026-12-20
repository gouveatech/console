<?php

declare(strict_types=1);

namespace GouveaTech\Console;

enum ExitCode: int
{
    case SUCCESS = 0;
    case FAILURE = 1;
    case USAGE = 64;
    case UNAVAILABLE = 69;
    case SOFTWARE = 70;
    case INTERRUPTED = 130;
}
