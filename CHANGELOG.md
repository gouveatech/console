# Changelog

## Unreleased

### Fixed (independent audit GT-FRAMEWORK-011-REAUDIT-001)

- Terminal sanitizer: unterminated escape sequences caused quadratic backtracking (a 150 KB run took 10 s); the pattern is now linear. Bidirectional overrides and line/paragraph separators are removed from terminal text.
- A failing `OutputInterface` no longer escapes `Application::run()`; the exit code is the command's own failure code, or 70 if a successful run could not report.
- Options named `no-*` can be declared and used; a `--no-x` option that collides with the negation of boolean `--x` is rejected at definition time.
- Names and shortcuts owned by global options (`--help`, `-h`, `--version`, `--json`, `--no-ansi`) can no longer be declared; they were silently shadowed.
- Digit shortcuts are rejected (ambiguous with negative numbers); `-` is accepted as a value for short options as it already was for long options.
- Help no longer builds ANSI sequences that the output layer always strips; confirmation prompts read at most 1,023 bytes per answer.

- Initial candidate implementation of the standalone command registry, typed parser, injectable input/output, safe JSON output, prompts, and optional Core service provider.
- Added security-focused tests, executable examples, cross-platform CI, and reproducible local benchmarks.
