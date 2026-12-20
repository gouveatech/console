<?php

declare(strict_types=1);

namespace GouveaTech\Console;

use InvalidArgumentException;

/** @phpstan-type OutputStream resource */
final class StreamOutput implements OutputInterface
{
    /** @param resource $stdout @param resource $stderr */
    public function __construct(
        private mixed $stdout,
        private mixed $stderr,
        private readonly ?bool $ansi = null,
    ) {
        if (!is_resource($stdout) || !is_resource($stderr)) {
            throw new InvalidArgumentException('Output streams must be open resources.');
        }
    }

    public static function fromProcess(): self
    {
        return new self(STDOUT, STDERR);
    }

    public function write(string $text, OutputChannel $channel = OutputChannel::STDOUT): void
    {
        $stream = $channel === OutputChannel::STDERR ? $this->stderr : $this->stdout;
        if (!is_resource($stream)) {
            return;
        }
        $safe = TextSanitizer::clean($text);
        $length = strlen($safe);
        for ($offset = 0; $offset < $length;) {
            $written = @fwrite($stream, substr($safe, $offset));
            if ($written === false || $written === 0) {
                return;
            }
            $offset += $written;
        }
    }

    public function writeLine(string $text = '', OutputChannel $channel = OutputChannel::STDOUT): void
    {
        $this->write($text . PHP_EOL, $channel);
    }

    public function supportsAnsi(): bool
    {
        if ($this->ansi !== null) {
            return $this->ansi && getenv('NO_COLOR') === false;
        }
        $stream = $this->stdout;
        $term = getenv('TERM');
        if (getenv('NO_COLOR') !== false || (is_string($term) && strtolower($term) === 'dumb')) {
            return false;
        }
        if (!function_exists('stream_isatty') || !stream_isatty($stream)) {
            return false;
        }
        if (PHP_OS_FAMILY === 'Windows') {
            return getenv('WT_SESSION') !== false
                || getenv('ANSICON') !== false
                || strtoupper((string) getenv('ConEmuANSI')) === 'ON'
                || (is_string($term) && $term !== '');
        }
        return true;
    }
}
