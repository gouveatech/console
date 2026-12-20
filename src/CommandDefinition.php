<?php

declare(strict_types=1);

namespace GouveaTech\Console;

use InvalidArgumentException;

final class CommandDefinition
{
    private const RESERVED_OPTIONS = ['help', 'version', 'json', 'no-ansi'];

    /** @var array<string, ArgumentDefinition> */
    private array $argumentMap = [];
    /** @var array<string, OptionDefinition> */
    private array $optionMap = [];
    /** @var array<string, OptionDefinition> */
    private array $shortcutMap = [];

    /**
     * @param list<ArgumentDefinition> $arguments
     * @param list<OptionDefinition> $options
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description = '',
        array $arguments = [],
        array $options = [],
        public readonly ?string $serviceId = null,
    ) {
        if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*(?::[a-zA-Z][a-zA-Z0-9_-]*)*$/D', $name)) {
            throw new InvalidArgumentException('Command names may contain namespace segments separated by colons.');
        }
        if ($serviceId !== null && trim($serviceId) === '') {
            throw new InvalidArgumentException('Command service IDs cannot be empty.');
        }
        $optionalSeen = false;
        foreach ($arguments as $argument) {
            if (isset($this->argumentMap[$argument->name])) {
                throw new InvalidArgumentException("Argument '{$argument->name}' is defined more than once.");
            }
            if (!$argument->required) {
                $optionalSeen = true;
            } elseif ($optionalSeen) {
                throw new InvalidArgumentException('Required positional arguments cannot follow optional arguments.');
            }
            $this->argumentMap[$argument->name] = $argument;
        }
        foreach ($options as $option) {
            if (in_array($option->name, self::RESERVED_OPTIONS, true) || $option->shortcut === 'h') {
                throw new InvalidArgumentException("Option '--{$option->name}' uses a name or shortcut reserved for global options (--help, -h, --version, --json, --no-ansi).");
            }
            if (isset($this->optionMap[$option->name])) {
                throw new InvalidArgumentException("Option '--{$option->name}' is defined more than once.");
            }
            if ($option->shortcut !== null && isset($this->shortcutMap[$option->shortcut])) {
                throw new InvalidArgumentException("Option shortcut '-{$option->shortcut}' is defined more than once.");
            }
            $this->optionMap[$option->name] = $option;
            if ($option->shortcut !== null) {
                $this->shortcutMap[$option->shortcut] = $option;
            }
        }
        foreach ($this->optionMap as $name => $option) {
            if (str_starts_with($name, 'no-') && isset($this->optionMap[substr($name, 3)]) && $this->optionMap[substr($name, 3)]->type === ValueType::BOOLEAN) {
                throw new InvalidArgumentException("Option '--{$name}' conflicts with the negated form of boolean option '--" . substr($name, 3) . "'.");
            }
        }
        $this->arguments = $arguments;
        $this->options = $options;
    }

    /** @var list<ArgumentDefinition> */
    private array $arguments;
    /** @var list<OptionDefinition> */
    private array $options;

    /** @return list<ArgumentDefinition> */
    public function arguments(): array
    {
        return $this->arguments;
    }

    /** @return list<OptionDefinition> */
    public function options(): array
    {
        return $this->options;
    }

    public function argument(string $name): ?ArgumentDefinition
    {
        return $this->argumentMap[$name] ?? null;
    }

    public function option(string $name): ?OptionDefinition
    {
        return $this->optionMap[$name] ?? null;
    }

    public function optionByShortcut(string $shortcut): ?OptionDefinition
    {
        return $this->shortcutMap[$shortcut] ?? null;
    }
}
