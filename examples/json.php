<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use GouveaTech\Console\Application;
use GouveaTech\Console\CommandDefinition;
use GouveaTech\Console\CommandInterface;
use GouveaTech\Console\CommandRegistry;
use GouveaTech\Console\InputInterface;
use GouveaTech\Console\OutputInterface;

$registry = new CommandRegistry();
$registry->register(new CommandDefinition('status', 'Print a sample status.'), static fn (): CommandInterface => new class implements CommandInterface {
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeLine('ready');
        return 0;
    }
});

exit((new Application($registry, '0.1.0-candidate'))->run(['console', '--json', 'status']));
