# GT-FRAMEWORK-011-REAUDIT-001 — Independent audit of `gouveatech/console` v0.1.0

> **Retomada:** Audit of `abd1b26` is complete. Six real defects were fixed in `6df87a5` with regression tests; CI is 12/12 green on that SHA.
> **Decisions:** Sanitization stays absolute (no ANSI is ever emitted by the stream output); global option names are reserved; no scope was added (no generators, scheduler or workers).
> **Verdict:** **APROVADO PARA RELEASE** at `6df87a5` (not at `abd1b26`). No tag, GitHub Release or Packagist publication was made.

Auditor: Claudinho (independent of the author, Capivara). Core and other stable libraries were not modified.

## Findings and fixes

| # | Severity | Finding | Evidence | Fix | Regression test |
|---|---|---|---|---|---|
| 1 | High (availability) | `TextSanitizer` backtracked quadratically on unterminated escape sequences. Output containing 150 KB of `ESC ]` took 10.2 s; 1 MiB would take minutes. Every output path sanitizes, so a command echoing hostile input could hang. | Timed probe on `abd1b26` | Possessive quantifiers; unterminated OSC/CSI runs are consumed to the next ESC/BEL. Now 3–11 ms for 300–600 KB floods | `testHostileEscapeFloodsAreSanitizedInLinearTime` (the old code does not finish it) |
| 2 | Medium | A throwing `OutputInterface` escaped `Application::run()` as an uncaught exception (the error path wrote again and threw again), for success, `--json` and usage errors. | Probe: `RuntimeException` escaped in 3 of 3 cases | `finish()` catches write failures: command failure codes are preserved, a successful run that could not report returns 70 | `testAnOutputThatThrowsNeverEscapes…`, `testCommandWritingToABrokenOutput…` |
| 3 | Medium | Options named `no-*` (for example `--no-cache`) were unusable: the parser always read them as the negation of `cache`. | Probe: "Unknown option '--no-cache'" | Exact name is tried first; a `no-x` option colliding with boolean `x` is rejected when the definition is built | `testAnOptionCalledNoSomething…`, `testANoOptionThatCollides…` |
| 4 | Medium | Commands could declare `--json`, `--help`, `--version`, `--no-ansi` or shortcut `-h`; the application consumed these tokens first, so the command's option was silently shadowed (`--json` as a command option was swallowed and turned the output into JSON). | Probe | Reserved names and `-h` are rejected at definition time | `testNamesAndShortcutsOwnedByGlobalOptions…` |
| 5 | Low | Digit shortcuts (`-1`) were ambiguous with negative numbers; `-` was a valid value for long options but not for short ones. | Probe | Shortcuts must be a letter; `-` is accepted for short options | `testDigitShortcuts…`, `testNegativeNumbersAndALoneDash…` |
| 6 | Low | Bidirectional overrides (U+202A–202E, U+2066–2069, U+200E/F, U+061C) and U+2028/2029 passed through to the terminal and could reorder or forge displayed lines. | Probe: all survived | Removed by the sanitizer | `testBidirectionalOverrides…` |
| 7 | Low | Help built ANSI bold sequences that the output layer always strips (dead and misleading code); confirmation prompts read an unbounded line with `fgets`. | Code review | ANSI construction removed from help; `fgets` bounded to 1,023 bytes | `testHelpNeverContainsEscapeSequences…`, `testAnOversizedPromptLine…` |

## Examined, no defect

- **Contracts:** typed parsing (ints reject `05`, `1e3`, hex and overflow; floats reject NaN/INF/overflow), defaults and required options, repeatable options, `--` handling, boolean forms, duplicate and conflicting options, unknown commands (the token is never echoed), help and version, exit codes (0/1/64/70, command codes outside 0–255 fail as software errors), JSON as one document for success and failure.
- **Hostile input:** 300 tokens, 20 KB tokens, 1 MiB total, invalid UTF-8 and C1 bytes, ESC inside values, newline in `ConsoleException` text (application-authored, kept deliberately).
- **Secrets:** `--token=…`, `--password=…` and bare positional values never appear in usage errors or JSON; unexpected exceptions become "An internal error occurred." unless debug is on; sensitive options and arguments are redacted from `options()`/`arguments()`.
- **Prompts:** confirmation defaults to No without a TTY (even when the default is Yes); `readSecret()` fails closed in the default adapter, so no secret is read, echoed or stored. The absence of a built-in no-echo reader is documented and enforced, not a defect.
- **No shell or process execution:** the source contains no `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen` or backtick use (grepped).
- **Isolation:** repeated runs in one process share no state; interleaved Fibers keep parsed values separate; with real Core, a scoped command service gets a fresh instance per work unit and, outside any scope, fails safely with "unavailable" (exit 1) without leaking the container error.

## Verification

| Check | Result |
|---|---|
| `composer validate --strict`, lint, `composer audit --locked` | Passed |
| PHPUnit | 40 tests, 123 assertions, 0 failures (25 original plus 15 regression tests). Ten of the new tests fail on the previous source and the flood test does not finish on it |
| PHPStan level max, no baseline | No errors |
| Examples (basic, JSON) | Passed |
| Code Audit (`scan . --fail-on low`, `--changed`) and git-meta | 0 findings |
| CI run `50639961653` on `6df87a5` | 12 / 12 jobs green: PHP 8.1–8.5 on Ubuntu and Windows, scoped Core integration, Code Audit and git metadata |

## Benchmarks (reproduced, Windows 11, PHP 8.5.13, `composer benchmark -- 10000`)

| Case | Author's sample ns/op | After fixes ns/op |
|---|---:|---:|
| Bootstrap | 647 | 790 |
| Parsing | 1,198 | 1,221 |
| Dispatch, 100 registered commands | 10,073 | 10,191 |
| Help (100 commands) | 917,026 | 903,003 |
| JSON output | 27,777 | 13,634 |
| Repeated dispatch | 13,593 | 9,177 |

Run-to-run noise is of that order; no regression was found. Memory stayed at 2 MiB before and after repetition. No comparison with Symfony Console or other frameworks was made or is claimed.

## Compatibility

PHP 8.1–8.5 on Ubuntu and Windows are proven by CI; locally only PHP 8.5.13 on Windows was available. The changes tighten the definition API (reserved names, letter shortcuts), which is acceptable because no release exists.

## Legitimate limitations

- No portable secure password reader; applications inject a platform-tested `PromptInterface`.
- `StreamOutput` ignores write errors such as a closed pipe, as CLI tools conventionally do.
- Text output never carries ANSI styling (design choice); `--no-ansi` only changes the capability reported to commands.
- Command authorization and side effects remain the application's responsibility.

## Commits

- `6df87a5` — fixes, regression tests, documentation (functional SHA, CI 12/12).
- The documentation-only commit with this report follows it.

## Verdict

**APROVADO PARA RELEASE** at `6df87a5` or a later documentation-only commit. The tag and Packagist publication remain the owner's decision.
