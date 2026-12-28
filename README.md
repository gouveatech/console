# GouveaTech Console

GouveaTech Console v0.2.0 is a PHP-first command line library for registering and running named commands. It is independent of the GouveaTech Core package and supports PHP 8.1 through 8.5.

## Install

```sh
composer require gouveatech/console:^0.2.0
```

## Requirements

- PHP `>=8.1 <8.6`.
- Composer 2 for installation; no runtime Composer package or PHP extension dependencies.
- Source-available license; see the [License section](#license).

The Core service provider is optional. Applications using it must install a compatible public `gouveatech/core` release separately.

## Define and run a command

```php
use GouveaTech\Console\Application;
use GouveaTech\Console\ArgumentDefinition;
use GouveaTech\Console\CommandDefinition;
use GouveaTech\Console\CommandInterface;
use GouveaTech\Console\CommandRegistry;
use GouveaTech\Console\InputInterface;
use GouveaTech\Console\OutputInterface;

$commands = new CommandRegistry();
$commands->register(
    new CommandDefinition('greet', 'Greet a person.', [new ArgumentDefinition('name')]),
    static fn (): CommandInterface => new class implements CommandInterface {
        public function execute(InputInterface $input, OutputInterface $output): int
        {
            $output->writeLine('Hello, ' . $input->argument('name') . '!');
            return 0;
        }
    },
);

exit((new Application($commands, '0.2.0'))->run($argv));
```

Run `php bin/console greet Ada`, `php bin/console --help`, or `php bin/console greet --help`. Global flags include `--version`, `--json`, and `--no-ansi`; they may follow the command, before an argument separator. Tokens after `--` remain positional input. Parse errors and unknown commands return exit code 64; documented exit codes and command failure handling are listed in [the API reference](docs/API.md#exit-codes).

## Arguments and options

Use `ArgumentDefinition` and `OptionDefinition` to describe strings, integers, finite floats, and booleans. Long options accept `--name=value` or `--name value`; one-character shortcuts accept `-n value`. Boolean options accept `--flag`, `--no-flag`, and explicit values such as `--flag=false`. Repeatable value options return a list. Short option clusters are rejected to keep parsing unambiguous. Shortcuts must be a single letter. `--help`, `-h`, `--version`, `--json` and `--no-ansi` belong to the application and cannot be declared by commands.

Mark credentials as sensitive. `InputInterface::option()` still gives the command the value, while `options()` and `arguments()` return `[REDACTED]` for sensitive fields. Avoid writing secrets yourself. In production, unexpected exceptions become a generic error; `ConsoleException` is reserved for safe user-facing messages.

## Output and prompts

`OutputInterface` is injectable. `StreamOutput` sanitizes terminal escape and control sequences, while `BufferedOutput` supports deterministic tests. `OutputFormatter` provides plain lists, tables, and JSON helpers. Application `--json` captures command output and emits one JSON document, including errors. Built-in output is plain text and does not emit ANSI styling; `StreamOutput` strips ANSI sequences even when `supportsAnsi()` reports terminal capability. `--no-ansi` reports ANSI as unavailable to the command.

Confirmation prompts default to No in non-interactive runs. The default stream adapter reads at most 1,023 bytes for a confirmation answer and does not read passwords because PHP has no portable built-in no-echo terminal reader. The library includes no password reader or password-length policy. Inject a platform-tested `PromptInterface` implementation to read secrets; it must suppress terminal echo, enforce an application-appropriate byte limit, and fail closed if echo cannot be suppressed. The library never invokes a shell.

## Optional Core integration

Register `GouveaTech\Console\Core\ConsoleServiceProvider` explicitly and add service-backed commands with `CommandRegistry::registerService()`. The resolver asks the Core container for a command on each dispatch, inside the active Core execution scope. Without the optional Core integration, register in-memory factories directly.

See [API](docs/API.md), [integration guide](docs/INTEGRATION.md), [architecture](ARCHITECTURE.md), and [security policy](SECURITY.md).

## Development

```sh
composer install
composer check
composer benchmark -- 10000
```

Benchmarks report local timings and memory for bootstrap, parsing, dispatch, help, JSON output, command registry scale, and repeated dispatch. They do not claim superiority over another console library.

## License

Version 0.2.0 is source-available under the MIT License, Commons Clause 1.0 and GouveaTech Commercial Integration and Attribution Addendum 1.0. It permits free use, study, modification, redistribution and integration into commercial software and paid SaaS products with substantial independent functionality, including where the package contributes substantially to product value. Selling or hosting the Software itself, or a substantially equivalent renamed or mechanically modified package, remains restricted. Preserve original notices and identify authorship accurately. The published 0.1.1 release remains under its original terms. This is not an OSI-approved Open Source license. See [LICENSE](LICENSE).
