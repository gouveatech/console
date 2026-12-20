# Threat Model

## Assets

- Credentials and tokens supplied to commands.
- Integrity of command selection, typed input, and returned process status.
- Terminal display integrity and machine-readable JSON output.
- Request, tenant, and worker scoped services resolved through Core.

## Trust boundaries

- `argv`, environment-provided strings, command output, and exception text are untrusted.
- Command factories and command implementations are trusted application code.
- Core service IDs are trusted configuration. User input is never treated as a service ID or class name.
- A custom prompt adapter is responsible for its platform's secure no-echo behavior.

## Controls

- Terminal sanitization removes ANSI/OSC sequences (linear time, even for unterminated floods), C0/C1 controls, bidirectional overrides and line separators, and replaces invalid UTF-8.
- An output destination that throws cannot crash the run: the result is a defined exit code (the command's failure code, or 70 when a successful run could not be reported). `StreamOutput` ignores write errors such as a closed pipe, as CLI tools conventionally do.

- Token count and size limits bound parser work.
- Definitions constrain allowed names and value types; unknown and ambiguous syntax fails closed.
- Scalar duplicate options are rejected; repeated values require an explicit repeatable definition.
- Terminal text is sanitized; JSON uses the standard encoder and invalid UTF-8 substitution.
- Sensitive fields are omitted from collection introspection. Invalid raw values are not included in parse errors.
- Unexpected exceptions are sanitized by default. Service resolution errors do not expose container internals.
- The default secret prompt refuses to read rather than displaying a password.
- No implicit shell execution or user-controlled class discovery exists.
- Core service commands resolve per invocation, preserving the active scope's lifetime rules.

## Residual risks and limits

- Commands can deliberately print their own secrets or return incorrect exit codes; the library cannot infer the sensitivity of arbitrary command output.
- A command can perform long-running or destructive work. Product applications must add their own authorization, cancellation, and confirmation policies.
- The library cannot make persistence operations transactional or prevent a command from retaining a scoped service itself.
- Windows/Linux secure password input requires a platform adapter. No password reader is included in this candidate.
- Debug mode may reveal exception details and should be disabled in production.
