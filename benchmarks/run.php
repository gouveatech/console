<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use GouveaTech\Console\Application;
use GouveaTech\Console\CommandDefinition;
use GouveaTech\Console\CommandInterface;
use GouveaTech\Console\CommandRegistry;
use GouveaTech\Console\InputInterface;
use GouveaTech\Console\OutputChannel;
use GouveaTech\Console\OutputInterface;

final class BenchCommand implements CommandInterface
{
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        return 0;
    }
}

final class NullOutput implements OutputInterface
{
    public function write(string $text, OutputChannel $channel = OutputChannel::STDOUT): void
    {
    }

    public function writeLine(string $text = '', OutputChannel $channel = OutputChannel::STDOUT): void
    {
    }

    public function supportsAnsi(): bool
    {
        return false;
    }
}

$iterations = max(1, min(100000, (int) ($argv[1] ?? 10000)));
$registry = new CommandRegistry();
for ($index = 0; $index < 100; $index++) {
    $registry->register(new CommandDefinition('bench:command-' . $index, 'Benchmark command dispatch.'), static fn (): CommandInterface => new BenchCommand());
}
$application = new Application($registry, 'benchmark');
$output = new NullOutput();
$results = [];
$measure = static function (string $name, callable $operation, int $count) use (&$results): void {
    $start = hrtime(true);
    for ($index = 0; $index < $count; $index++) {
        $operation();
    }
    $elapsed = hrtime(true) - $start;
    $results[$name] = ['iterations' => $count, 'total_ns' => $elapsed, 'ns_per_op' => (int) ($elapsed / $count)];
};

$measure('bootstrap', static function (): void {
    new Application(new CommandRegistry(), 'benchmark');
}, $iterations);
$parser = new \GouveaTech\Console\InputParser();
$parseDefinition = new CommandDefinition('bench:parse');
$measure('parsing', static fn (): \GouveaTech\Console\ParsedInput => $parser->parse($parseDefinition, []), $iterations);
$measure('dispatch', static fn (): int => $application->runArguments(['bench:command-42'], $output), $iterations);
$measure('help', static fn (): int => $application->runArguments(['--help'], $output), max(1, min($iterations, 1000)));
$measure('json_output', static fn (): int => $application->runArguments(['--json', 'bench:command-42'], $output), $iterations);
$memoryBeforeRepeat = memory_get_usage(true);
$measure('repeated_100_commands', static function () use ($application, $output): void {
    $application->runArguments(['bench:command-99'], $output);
}, $iterations);
gc_collect_cycles();
$results['memory'] = [
    'baseline_bytes' => $memoryBeforeRepeat,
    'after_repetition_bytes' => memory_get_usage(true),
    'peak_bytes' => memory_get_peak_usage(true),
    'registered_commands' => count($registry->definitions()),
];
echo json_encode(['php' => PHP_VERSION, 'iterations' => $iterations, 'metrics' => $results], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT) . PHP_EOL;
