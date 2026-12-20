<?php

declare(strict_types=1);

namespace GouveaTech\Console;

use GouveaTech\Console\Exception\ConsoleException;

final class CommandNotFoundException extends ConsoleException
{
    public function __construct()
    {
        parent::__construct('Unknown command. Run with --help to list available commands.');
    }
}
