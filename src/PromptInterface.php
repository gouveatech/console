<?php

declare(strict_types=1);

namespace GouveaTech\Console;

interface PromptInterface
{
    public function isInteractive(): bool;

    public function confirm(string $question, bool $default = false): bool;

    /** Must fail closed if the implementation cannot suppress terminal echo. */
    public function readSecret(string $prompt): string;
}
