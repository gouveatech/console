# GT-FRAMEWORK-011 — Console candidate

## Retomada

- Implemented standalone command APIs, bounded typed parsing, injectable output/prompts, optional Core resolution, documentation, tests, examples, and benchmarks.
- Candidate scope remains v0.1.0; no tag, release, or Packagist publication is authorized by this mission.
- Local gates pass on PHP 8.5.13; functional commit `7010c58e93ad516d9d9788c477bc164ee2bdad8d` and report commit `75763e9c72ad84e83dc26c3ab4873705e3420856` each passed all 12 CI jobs.
- No functional defects remain from the checks performed; the only documented platform limit is that secure password input needs an injected no-echo prompt adapter.

## Scope and architecture

The package is `gouveatech/console`, PHP `>=8.1 <8.6`, MIT, Composer PSR-4. It has no runtime dependencies. Core `v0.1.0` is a development-only dependency for the real scoped-container integration test.

`Application` dispatches named and namespaced commands. `CommandRegistry` stores immutable definitions with in-memory factories or trusted service IDs and can be frozen after bootstrap. `ArgumentDefinition` and `OptionDefinition` describe typed values, defaults, repeatability, and sensitive fields. `InputParser` rejects ambiguous syntax and applies limits before command lookup. Input, output, and prompts are injectable.

The optional `Core\ConsoleServiceProvider` is explicit. Its resolver asks Core for a service-backed command at dispatch time, so the command resolves under the currently active execution scope. No request or tenant object is retained by Console. Human output includes simple accessible text tables/lists; `--json` produces one structured JSON document. `--no-ansi` overrides terminal detection. Unexpected exceptions are sanitized, and invalid command status values fail as software errors.

The default stream prompt supports confirmation, defaults to No in non-interactive runs, and refuses password input because it cannot suppress terminal echo portably. Applications can inject a platform-tested secure prompt adapter. No shell execution, generators, scaffolding, migrations, workers, or scheduler behavior was added.

## Tests and quality

Local validation on Windows, PHP 8.5.13:

- `composer validate --strict`: passed.
- PHP lint across source, tests, examples, and benchmarks: passed.
- PHPUnit: 25 tests, 69 assertions, all passed, including typed parser cases, hostile input/output, JSON, sensitive redaction, errors/exit codes, non-interactive prompts, Fibers, and scoped Core dispatch.
- PHPStan maximum, no baseline: passed with no errors.
- Composer audit against `composer.lock`: no vulnerability advisories.
- Executable basic and JSON examples: passed.
- `gtaudit.py scan --changed`: 54 files scanned, 0 findings.
- `composer check`: passed.

## Reproducible benchmark

Command: `composer benchmark -- 10000`, PHP 8.5.13 on Windows. The help case uses 1,000 iterations; other timing cases use 10,000. Values are single-run local observations, not cross-platform or comparative claims.

| Case | ns/op |
|---|---:|
| Bootstrap | 647 |
| Parsing | 1,198 |
| Dispatch with 100 registered commands | 10,073 |
| Help | 917,026 |
| JSON output | 27,777 |
| Repeated dispatch | 13,593 |

Memory reported 2,097,152 bytes before and after repeated dispatch, with a 2,097,152-byte peak. The benchmark is diagnostic and does not claim superiority over Symfony Console.

## Publication and CI

The target repository was initially empty. Functional SHA: `7010c58e93ad516d9d9788c477bc164ee2bdad8d`. GitHub Actions [run 50636920630](https://github.com/gouveatech/console/actions/runs/50636920630) passed 12/12 jobs: PHP 8.1–8.5 on Ubuntu and Windows, the scoped Core integration job, and the Code Audit/git-meta job. The first report commit `75763e9c72ad84e83dc26c3ab4873705e3420856` passed the same 12/12 jobs in [run 50637217471](https://github.com/gouveatech/console/actions/runs/50637217471).

No tag, stable release, or Packagist publication was created.

## Limitations

The package does not include a portable secure no-echo password prompt; the default fails closed. Windows and Linux matrix results remain unverified until GitHub Actions completes. Command authorization and side-effect policy remain the consuming application's responsibility.
