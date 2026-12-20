<?php

declare(strict_types=1);

namespace GouveaTech\Console;

final class BufferedOutput implements OutputInterface
{
    /** @var list<array{channel: string, text: string}> */
    private array $messages = [];

    public function write(string $text, OutputChannel $channel = OutputChannel::STDOUT): void
    {
        if ($text !== '') {
            $this->messages[] = ['channel' => $channel->value, 'text' => TextSanitizer::clean($text)];
        }
    }

    public function writeLine(string $text = '', OutputChannel $channel = OutputChannel::STDOUT): void
    {
        $this->write($text . "\n", $channel);
    }

    public function supportsAnsi(): bool
    {
        return false;
    }

    /** @return list<array{channel: string, text: string}> */
    public function messages(): array
    {
        return $this->messages;
    }
}
