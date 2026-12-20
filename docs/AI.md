# AI-Assisted Command Development

AI-generated commands should use explicit `CommandDefinition` metadata and named input accessors. Do not use user input as a class name, service ID, file path, or shell command without an application-specific validation and authorization layer. Mark credentials sensitive, avoid logging them, and use an injected no-echo prompt adapter for interactive secrets.

Before adding a command, inspect existing application services and reuse their contracts. Add tests for invalid input, non-interactive behavior, exit codes, and hostile terminal text. Do not treat a command's `--help` output as authorization to run it.
