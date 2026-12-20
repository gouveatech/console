<?php

declare(strict_types=1);

namespace GouveaTech\Console;

interface CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int;
}
