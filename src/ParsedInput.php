<?php

declare(strict_types=1);

namespace GouveaTech\Console;

final class ParsedInput implements InputInterface
{
    /**
     * @param array<string, mixed> $arguments
     * @param array<string, mixed> $options
     */
    public function __construct(
        private readonly CommandDefinition $definition,
        private readonly array $arguments,
        private readonly array $options,
        private readonly ?PromptInterface $prompts = null,
    ) {
    }

    public function argument(string $name): mixed
    {
        return $this->arguments[$name] ?? null;
    }

    public function option(string $name): mixed
    {
        return $this->options[$name] ?? null;
    }

    public function hasOption(string $name): bool
    {
        return array_key_exists($name, $this->options);
    }

    /** @return array<string, mixed> */
    public function arguments(): array
    {
        return $this->redact($this->arguments, true);
    }

    /** @return array<string, mixed> */
    public function options(): array
    {
        return $this->redact($this->options, false);
    }

    public function isInteractive(): bool
    {
        return $this->prompts?->isInteractive() ?? false;
    }

    public function confirm(string $question, bool $default = false): bool
    {
        return $this->prompts?->confirm($question, $default) ?? false;
    }

    public function readSecret(string $prompt): string
    {
        if ($this->prompts === null) {
            throw new Exception\ConsoleException('Secure interactive input is unavailable.');
        }
        return $this->prompts->readSecret($prompt);
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    private function redact(array $values, bool $arguments): array
    {
        foreach ($values as $name => $value) {
            $definition = $arguments ? $this->definition->argument($name) : $this->definition->option($name);
            if ($definition?->sensitive) {
                $values[$name] = '[REDACTED]';
            }
        }
        return $values;
    }
}
