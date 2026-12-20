<?php

declare(strict_types=1);

namespace GouveaTech\Console;

interface OutputInterface
{
    public function write(string $text, OutputChannel $channel = OutputChannel::STDOUT): void;

    public function writeLine(string $text = '', OutputChannel $channel = OutputChannel::STDOUT): void;

    public function supportsAnsi(): bool;
}
