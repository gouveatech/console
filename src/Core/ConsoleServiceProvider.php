<?php

declare(strict_types=1);

namespace GouveaTech\Console\Core;

use GouveaTech\Console\Application as ConsoleApplication;
use GouveaTech\Console\CommandRegistry;
use GouveaTech\Console\CommandResolverInterface;
use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Config\ConfigRepository;
use GouveaTech\Core\Container\Container;
use GouveaTech\Core\Container\Lifetime;
use GouveaTech\Core\Provider\ServiceProvider;
use LogicException;

/** Explicit opt-in provider; Console can be used without registering this provider. */
final class ConsoleServiceProvider implements ServiceProvider
{
    public function __construct(private readonly CommandRegistry $registry, private readonly string $version = 'dev')
    {
    }

    public function id(): string
    {
        return 'gouveatech.console';
    }

    public function dependencies(): array
    {
        return [];
    }

    public function register(Container $container, ConfigRepository $configuration): void
    {
        $container->instance(CommandRegistry::class, $this->registry);
        $registry = $this->registry;
        $version = $this->version;
        $container->factory(CommandResolverInterface::class, static fn (Container $active): CommandResolverInterface => new CoreCommandResolver($active, $registry));
        $container->factory(ConsoleApplication::class, static function (Container $active) use ($registry, $version): ConsoleApplication {
            $resolver = $active->get(CommandResolverInterface::class);
            if (!$resolver instanceof CommandResolverInterface) {
                throw new LogicException('The Core command resolver registration is invalid.');
            }
            return new ConsoleApplication($registry, $version, $resolver);
        }, Lifetime::TRANSIENT);
    }

    public function boot(Application $application): void
    {
    }

    public function shutdown(Application $application): void
    {
    }
}
