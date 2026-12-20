<?php

declare(strict_types=1);

namespace GouveaTech\Console;

final class AnsiDisabledOutput implements OutputInterface
{
    public function __construct(private readonly OutputInterface $inner)
    {
    }

    public function write(string $text, OutputChannel $channel = OutputChannel::STDOUT): void
    {
        $this->inner->write($text, $channel);
    }

    public function writeLine(string $text = '', OutputChannel $channel = OutputChannel::STDOUT): void
    {
        $this->inner->writeLine($text, $channel);
    }

    public function supportsAnsi(): bool
    {
        return false;
    }
}
