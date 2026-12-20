<?php

declare(strict_types=1);

namespace GouveaTech\Console;

use InvalidArgumentException;
use LogicException;

final class CommandRegistry
{
    /** @var array<string, array{definition: CommandDefinition, factory: (callable(): CommandInterface)|null}> */
    private array $entries = [];
    private bool $frozen = false;

    /** Register an in-memory factory; it is invoked for every dispatch. */
    public function register(CommandDefinition $definition, callable $factory): self
    {
        return $this->add($definition, $factory);
    }

    /** Register a Core or PSR-11 service ID resolved by an injected resolver at dispatch time. */
    public function registerService(CommandDefinition $definition, string $serviceId): self
    {
        if (trim($serviceId) === '') {
            throw new InvalidArgumentException('Command service IDs cannot be empty.');
        }
        return $this->add(new CommandDefinition(
            $definition->name,
            $definition->description,
            $definition->arguments(),
            $definition->options(),
            $serviceId,
        ), null);
    }

    public function freeze(): self
    {
        $this->frozen = true;
        return $this;
    }

    public function isFrozen(): bool
    {
        return $this->frozen;
    }

    /** @return list<CommandDefinition> */
    public function definitions(): array
    {
        return array_map(static fn (array $entry): CommandDefinition => $entry['definition'], array_values($this->entries));
    }

    public function definition(string $name): ?CommandDefinition
    {
        return $this->entries[$name]['definition'] ?? null;
    }

    /** @internal @return callable(): CommandInterface|null */
    public function factory(string $name): ?callable
    {
        return $this->entries[$name]['factory'] ?? null;
    }

    /** @internal */
    private function add(CommandDefinition $definition, ?callable $factory): self
    {
        if ($this->frozen) {
            throw new LogicException('The command registry is frozen.');
        }
        if (isset($this->entries[$definition->name])) {
            throw new InvalidArgumentException("Command '{$definition->name}' is already registered.");
        }
        $this->entries[$definition->name] = ['definition' => $definition, 'factory' => $factory];
        return $this;
    }
}
