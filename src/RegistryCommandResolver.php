<?php

declare(strict_types=1);

namespace GouveaTech\Console;

use GouveaTech\Console\Exception\ConsoleException;
use Throwable;

final class RegistryCommandResolver implements CommandResolverInterface
{
    public function __construct(private readonly CommandRegistry $registry)
    {
    }

    public function resolve(CommandDefinition $definition): CommandInterface
    {
        $factory = $this->registry->factory($definition->name);
        if ($factory === null) {
            throw new ConsoleException("Command '{$definition->name}' has no configured resolver.");
        }
        try {
            $command = $factory();
        } catch (Throwable) {
            throw new ConsoleException("Command '{$definition->name}' could not be created.");
        }
        if (!$command instanceof CommandInterface) {
            throw new ConsoleException("Command '{$definition->name}' resolved to an invalid service.");
        }
        return $command;
    }
}
