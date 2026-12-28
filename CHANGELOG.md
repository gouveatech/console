# Changelog

## 0.2.0 - 2026-12-27

- Apply the approved GouveaTech source-available license terms. The published 0.1.1 release remains under its original terms.
- Update the optional Core integration development constraint to public `^0.2.1`.
- No PHP API or runtime requirements changed.

## 0.1.1 — 2026-12-20

### Fixed

- Composer-installed examples now load the consumer's autoloader instead of looking for a nonexistent `vendor/` directory inside the package.

## 0.1.0 — 2026-12-20

First stable release.

### Added

- PHP-first command registry, typed argument and option parser, injectable input/output, JSON and human-readable output, prompts, exit codes, and optional explicit Core integration.
- Executable examples, security-focused tests, cross-platform CI, and reproducible local benchmarks.

### Fixed during independent audit (GT-FRAMEWORK-011-REAUDIT-001)

- Terminal sanitizer: unterminated escape sequences caused quadratic backtracking (a 150 KB run took 10 s); the pattern is now linear. Bidirectional overrides and line/paragraph separators are removed from terminal text.
- A failing `OutputInterface` no longer escapes `Application::run()`; the exit code is the command's own failure code, or 70 if a successful run could not report.
- Options named `no-*` can be declared and used; a `--no-x` option that collides with the negation of boolean `--x` is rejected at definition time.
- Names and shortcuts owned by global options (`--help`, `-h`, `--version`, `--json`, `--no-ansi`) can no longer be declared; they were silently shadowed.
- Digit shortcuts are rejected (ambiguous with negative numbers); `-` is accepted as a value for short options as it already was for long options.
- Help no longer builds ANSI sequences that the output layer always strips; confirmation prompts read at most 1,023 bytes per answer.
