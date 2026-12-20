<?php

declare(strict_types=1);

namespace GouveaTech\Console\Tests;

use GouveaTech\Console\Application as ConsoleApplication;
use GouveaTech\Console\BufferedOutput;
use GouveaTech\Console\CommandDefinition;
use GouveaTech\Console\CommandInterface;
use GouveaTech\Console\CommandRegistry;
use GouveaTech\Console\Core\ConsoleServiceProvider;
use GouveaTech\Console\InputInterface;
use GouveaTech\Console\OutputInterface;
use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Container\Lifetime;
use GouveaTech\Core\Lifecycle\WorkUnitType;
use PHPUnit\Framework\TestCase;

final class CoreIntegrationTest extends TestCase
{
    public function testServiceBackedCommandResolvesInsideActiveCoreScope(): void
    {
        $registry = new CommandRegistry();
        $registry->registerService(new CommandDefinition('scoped:probe'), ScopedCommand::class);
        $core = new Application();
        $core->container()->bind(ScopedMarker::class, lifetime: Lifetime::SCOPED);
        $core->container()->bind(ScopedCommand::class, lifetime: Lifetime::SCOPED);
        $core->registerProvider(new ConsoleServiceProvider($registry, 'test'));
        $core->boot();
        $output = new BufferedOutput();

        $code = $core->run(WorkUnitType::CLI_COMMAND, static function () use ($core, $output): int {
            $console = $core->container()->get(ConsoleApplication::class);
            self::assertInstanceOf(ConsoleApplication::class, $console);
            return $console->runArguments(['scoped:probe'], $output);
        }, 'console-test');

        self::assertSame(0, $code);
        self::assertSame('scope-active', trim($output->messages()[0]['text']));
        self::assertSame(0, $core->container()->activeScopeCount());
        $core->shutdown();
    }
}

final class ScopedMarker
{
    public function __construct(public readonly string $value = 'scope-active')
    {
    }
}

final class ScopedCommand implements CommandInterface
{
    public function __construct(private readonly ScopedMarker $marker)
    {
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeLine($this->marker->value);
        return 0;
    }
}
