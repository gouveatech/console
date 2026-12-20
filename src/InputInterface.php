<?php

declare(strict_types=1);

namespace GouveaTech\Console;

interface InputInterface
{
    public function argument(string $name): mixed;

    public function option(string $name): mixed;

    public function hasOption(string $name): bool;

    /** @return array<string, mixed> Sensitive values are redacted. */
    public function arguments(): array;

    /** @return array<string, mixed> Sensitive values are redacted. */
    public function options(): array;

    public function isInteractive(): bool;

    public function confirm(string $question, bool $default = false): bool;

    public function readSecret(string $prompt): string;
}
