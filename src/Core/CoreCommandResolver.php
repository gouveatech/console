<?php

declare(strict_types=1);

namespace GouveaTech\Console\Core;

use GouveaTech\Console\CommandDefinition;
use GouveaTech\Console\CommandInterface;
use GouveaTech\Console\CommandResolverInterface;
use GouveaTech\Console\Exception\ConsoleException;
use GouveaTech\Console\RegistryCommandResolver;
use GouveaTech\Console\CommandRegistry;
use GouveaTech\Core\Container\Container;
use Throwable;

/** Resolves service-backed commands from the active Core container scope per invocation. */
final class CoreCommandResolver implements CommandResolverInterface
{
    private readonly RegistryCommandResolver $fallback;

    public function __construct(private readonly Container $container, CommandRegistry $registry)
    {
        $this->fallback = new RegistryCommandResolver($registry);
    }

    public function resolve(CommandDefinition $definition): CommandInterface
    {
        if ($definition->serviceId === null) {
            return $this->fallback->resolve($definition);
        }
        try {
            $command = $this->container->get($definition->serviceId);
        } catch (Throwable) {
            throw new ConsoleException("Command '{$definition->name}' is unavailable.");
        }
        if (!$command instanceof CommandInterface) {
            throw new ConsoleException("Command '{$definition->name}' resolved to an invalid service.");
        }
        return $command;
    }
}
