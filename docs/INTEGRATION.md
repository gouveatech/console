# Integration Guide

## Independent use

Create a `CommandRegistry`, add definitions and factories, then pass it to `Application`. Keep factories small and let the command constructor receive only the dependencies it needs. Freeze the registry after bootstrap if the process is persistent.

## Core integration

The integration is optional and explicit:

```php
$registry->registerService($definition, RebuildIndexCommand::class);
$core->registerProvider(new ConsoleServiceProvider($registry, $version));
$core->boot();

$core->run(WorkUnitType::CLI_COMMAND, function () use ($core, $argv): int {
    return $core->container()->get(ConsoleApplication::class)->run($argv);
}, 'cli');
```

Register a command service in Core with an appropriate transient or scoped lifetime. Resolve and run the Console application inside the Core work unit so command dependencies are obtained from the active scope. Do not retain request or tenant services in a long-lived command singleton.

## Future framework tools

The command namespace and typed definitions can support future `gt make:*` generators and scaffolding. The same application contract can host migrations, workers, and scheduler commands. These integrations must define their own authorization and transaction boundaries. They are future consumers; this candidate does not generate files, manage child processes, or execute shell strings.

## Tests and automation

Inject `BufferedOutput` and a fake `PromptInterface` to test output and interaction without a terminal. Use isolated temporary directories when a future command writes files. Never run tests against real customer data or production services.
