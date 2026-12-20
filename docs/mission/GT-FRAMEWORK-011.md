# GT-FRAMEWORK-011 — Console candidate

## Retomada

- Implemented standalone command APIs, bounded typed parsing, injectable output/prompts, optional Core resolution, documentation, tests, examples, and benchmarks.
- Candidate scope remains v0.1.0; no tag, release, or Packagist publication is authorized by this mission.
- Local gates pass on PHP 8.5.13; GitHub CI has not run yet because the empty remote has not received the first commit.
- Next: commit and push the candidate, verify every CI job, record the final SHA/results, and release the governance reservation.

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

The target repository was initially empty. The candidate will be pushed to `main`; the first publication SHA and GitHub Actions results will be added after the remote run completes. The CI matrix is PHP 8.1–8.5 on Ubuntu and Windows, with an additional Core integration job and Code Audit/git-meta job.

No tag, stable release, or Packagist publication was created.

## Limitations

The package does not include a portable secure no-echo password prompt; the default fails closed. Windows and Linux matrix results remain unverified until GitHub Actions completes. Command authorization and side-effect policy remain the consuming application's responsibility.
