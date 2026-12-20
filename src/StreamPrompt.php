<?php

declare(strict_types=1);

namespace GouveaTech\Console;

use GouveaTech\Console\Exception\ConsoleException;
use InvalidArgumentException;

/** A plain confirmation reader; secret input requires an explicitly supplied secure adapter. */
final class StreamPrompt implements PromptInterface
{
    /** @param resource $input */
    public function __construct(
        private mixed $input,
        private readonly OutputInterface $output,
        private readonly bool $interactive,
    ) {
        if (!is_resource($input)) {
            throw new InvalidArgumentException('Prompt input must be an open resource.');
        }
    }

    public function isInteractive(): bool
    {
        return $this->interactive;
    }

    public function confirm(string $question, bool $default = false): bool
    {
        if (!$this->interactive) {
            return false;
        }
        $suffix = $default ? ' [Y/n] ' : ' [y/N] ';
        $this->output->write(TextSanitizer::clean($question) . $suffix);
        $answer = fgets($this->input, 1024);
        if ($answer === false || trim($answer) === '') {
            return $default;
        }
        return in_array(strtolower(trim($answer)), ['y', 'yes'], true);
    }

    public function readSecret(string $prompt): string
    {
        throw new ConsoleException('Secure interactive input is unavailable in the default stream adapter.');
    }
}
