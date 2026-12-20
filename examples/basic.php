<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use GouveaTech\Console\Application;
use GouveaTech\Console\ArgumentDefinition;
use GouveaTech\Console\CommandDefinition;
use GouveaTech\Console\CommandInterface;
use GouveaTech\Console\CommandRegistry;
use GouveaTech\Console\InputInterface;
use GouveaTech\Console\OutputInterface;
use GouveaTech\Console\Exception\ConsoleException;

$registry = new CommandRegistry();
$registry->register(
    new CommandDefinition('greet', 'Print a greeting.', [new ArgumentDefinition('name')]),
    static fn (): CommandInterface => new class implements CommandInterface {
        public function execute(InputInterface $input, OutputInterface $output): int
        {
            $name = $input->argument('name');
            if (!is_string($name)) {
                throw new ConsoleException('A name is required.');
            }
            $output->writeLine('Hello, ' . $name . '!');
            return 0;
        }
    },
);

$processArguments = array_values(array_map(
    static fn (mixed $argument): string => is_scalar($argument) ? (string) $argument : '',
    is_array($_SERVER['argv'] ?? null) ? $_SERVER['argv'] : [],
));
exit((new Application($registry, '0.1.0-candidate'))->run($processArguments));
