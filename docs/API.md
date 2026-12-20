# API Reference

## Application

`Application(CommandRegistry $registry, string $version = 'dev', ?CommandResolverInterface $resolver = null, bool $debug = false)` is the command-line entry point. `run(array $argv, ?OutputInterface $output = null, ?PromptInterface $prompts = null)` accepts full process argv; `runArguments()` accepts tokens without the executable name. Both return an integer in the process exit-code range 0–255.

## Commands

`CommandInterface::execute(InputInterface $input, OutputInterface $output): int` is the command contract. `CommandDefinition` carries its name, description, ordered positional arguments, declared options, and optional service ID. Names can contain colon-separated namespace segments.

`CommandRegistry::register()` stores a factory. The factory runs for every dispatch and must return `CommandInterface`. `registerService()` stores a trusted service ID for an injected resolver. Duplicate command names fail. `freeze()` blocks later registration.

## Typed input

`ArgumentDefinition` and `OptionDefinition` support `ValueType::STRING`, `INTEGER`, `FLOAT`, and `BOOLEAN`. Arguments are positional and required by default. Options may have one-character shortcuts, defaults, required status, repeatability, descriptions, and a sensitive marker. Required positional arguments cannot follow optional ones.

`InputInterface::argument()` / `option()` return a typed value. `arguments()` / `options()` redact sensitive values. Repeatable options return lists. Confirmation returns false in non-interactive mode. The default stream confirmation reader reads at most 1,023 bytes per answer. Secret reading delegates to a prompt adapter and fails closed by default; no password reader or password-length policy is built in. A custom adapter must suppress terminal echo, enforce an application-appropriate byte limit, and fail closed if it cannot suppress echo.

## Output

`OutputInterface` supports stdout/stderr channels and ANSI capability discovery. `StreamOutput` writes sanitized text. Built-in output and formatters do not emit ANSI styling; `StreamOutput` strips ANSI escape sequences whether or not `supportsAnsi()` is true. `--no-ansi` makes that capability false for the command. `BufferedOutput` captures messages for tests and structured JSON mode. `OutputFormatter` supplies `list()`, `table()`, and `json()` helpers.

## Exit codes

`ExitCode` names success (0), failure (1), usage (64), unavailable (69), software error (70), and interruption (130). Commands may return any integer from 0 through 255. Application parse/unknown-command failures return 64; safe `ConsoleException` failures return 1; unexpected failures and invalid command statuses return 70.

## Global flags

- `--help` and `-h`: application or command help.
- `--version`: configured application version.
- `--json`: one JSON envelope for success or failure.
- `--no-ansi`: disable ANSI in the output capability presented to commands.

Global flags are recognized before the positional argument separator `--`. Tokens after that separator are passed to the command as positional input, including strings that match global flag names.
