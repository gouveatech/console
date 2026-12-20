# Architecture

## Components

- `CommandDefinition` is immutable metadata for a command, its positional arguments, and options.
- `CommandRegistry` rejects duplicate names and can be frozen after bootstrap. It stores factory closures or service IDs, not mutable per-run input.
- `InputParser` is a deterministic bounded parser. It casts declared values and rejects unknown options, duplicate scalar options, unsupported short clusters, missing values, and excess positionals.
- `Application` handles global flags, help/version, resolver calls, exit status, safe exceptions, and the JSON envelope.
- `InputInterface`, `OutputInterface`, and `PromptInterface` are injection boundaries for commands and tests.
- `OutputFormatter` builds simple text tables/lists and JSON. Output adapters sanitize terminal text.
- `Core\ConsoleServiceProvider` is an opt-in adapter. Its resolver obtains service-backed commands from the Core container at dispatch time.

## Lifecycle and state

Each `Application` and registry is an explicit object owned by the caller. No mutable static registry, process-wide service locator, or request context is used. Parsing values are created for a single call. A command service ID is resolved each time it is dispatched, so Core can return the instance associated with its active execution scope. The registry may be frozen after bootstrap.

Nested calls to `Application::runArguments()` are independent calls. The library does not create Fibers or retain command inputs after return. Applications that share one registry across Fibers must not mutate that registry during dispatch; freezing it provides this guarantee.

## Error and output rules

Known `ConsoleException` messages are safe user-facing text. Unexpected throwables are reduced to a generic message unless the application is explicitly configured for debug output. JSON mode buffers command writes and serializes one structured result. Text output removes ANSI and terminal controls, substitutes invalid UTF-8 bytes, and strips carriage returns.

## Deferred work

This candidate defines a foundation for future `gt make:*` commands, migration tools, workers, schedulers, and framework skeletons. It does not implement generators, scaffolding, shell execution, process management, or a plugin discovery system.
