<?php

declare(strict_types=1);

namespace GouveaTech\Console;

interface CommandResolverInterface
{
    public function resolve(CommandDefinition $definition): CommandInterface;
}
