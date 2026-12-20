# GT-FRAMEWORK-011-RELEASE-FINAL

## Retomada

- Packagist v0.1.0 was installed and checked; its bundled examples exposed an autoloader-path defect.
- The fix is published as v0.1.1 at `1d421c420535c74bfa0afd4a0fa612d1ded106f6`; v0.1.0 remains unchanged.
- Public Console and Core + Console + Logging + Events consumers pass with stable Packagist ZIP distributions.
- Claudinho's Encryption report confirms its public homologation; the consolidated inventory is updated after both results.

## Veredito

**APROVADO, PUBLICADO E HOMOLOGADO na versão Console v0.1.1.** Console v0.1.0 remains available at its original tag, but its packaged examples looked for an autoloader inside the Console package and failed in a Composer consumer. The defect is corrected in v0.1.1; no published tag was moved.

## Packagist e referências

All package installs used Composer stable constraints, no project repositories, no VCS/path repositories, no aliases, no `dev-main`, and `--prefer-dist`. The isolated Composer home had no custom repositories.

| Package | Version | Packagist source | Packagist dist |
|---|---|---|---|
| `gouveatech/console` | `v0.1.0` | `830a8df87230c00d36d88d67f570acef825eea94` | ZIP `830a8df87230c00d36d88d67f570acef825eea94` |
| `gouveatech/console` | `v0.1.1` | `1d421c420535c74bfa0afd4a0fa612d1ded106f6` | ZIP `1d421c420535c74bfa0afd4a0fa612d1ded106f6` |
| `gouveatech/core` | `v0.1.0` | `e03116a64232126ba6fedffca6709a9e9142c47c` | ZIP `e03116a64232126ba6fedffca6709a9e9142c47c` |
| `gouveatech/logging` | `v0.1.0` | `3fecedcaaf962095b7042e314e22dc6288011f14` | ZIP `3fecedcaaf962095b7042e314e22dc6288011f14` |
| `gouveatech/events` | `v0.1.0` | `a520c1a6a1b96555e2ef7605f3cc507f5fd9ddc5` | ZIP `a520c1a6a1b96555e2ef7605f3cc507f5fd9ddc5` |

Packagist source and dist references for each installed version matched the tag target. `vendor/composer/installed.json` reported `installation-source: dist`. The integrated consumer's stable transitive dependencies were `psr/container 2.0.2`, `psr/event-dispatcher 1.0.0`, and `psr/log 3.0.2`.

## Console consumers

Temporary consumer directories, all separate from development checkouts:

- v0.1.0: `C:\Users\User\AppData\Local\Temp\gt-framework-010-011-public-20261220-capivara\console`
- v0.1.1: `C:\Users\User\AppData\Local\Temp\gt-framework-010-011-public-20261220-capivara\console-v011`

Both versions were required from public Packagist with stable constraints and extracted from ZIP dist. `composer validate --strict` and `composer audit --locked` passed without advisories. Autoload checks resolved `GouveaTech\\Console\\Application` and `CommandInterface` through PSR-4.

The functional smoke passed command registration and execution, typed integer arguments/options, repeatable options, `--no-enabled`, `--help`, `--version`, valid JSON output, exit codes 23 and 64, ANSI/control/invalid-byte sanitization, output failure returning 70, non-interactive confirmation failing closed, and default secret input failing closed.

The public v0.1.0 `examples/basic.php` failed because it resolved `vendor/autoload.php` under `vendor/gouveatech/console`. Both bundled examples used the same incorrect path. v0.1.1 adds `examples/autoload.php`, which supports both repository and Composer package layouts; PHPUnit regression coverage exercises both shipped examples in the installed-package directory structure. With v0.1.1 installed from Packagist, `examples/basic.php greet Ada` printed `Hello, Ada!`, `examples/json.php` produced valid JSON, and the full functional smoke passed.

## Integrated consumer

The temporary integrated consumer at `C:\Users\User\AppData\Local\Temp\gt-framework-010-011-public-20261220-capivara\integrated` installed Core v0.1.0, Console v0.1.1, Logging v0.1.0, and Events v0.1.0 from Packagist ZIP dist. It contains no custom repositories. `composer validate --strict` and `composer audit --locked` passed without advisories.

Core resolved a scoped Console command inside two `CLI_COMMAND` work units. Each command emitted a log and dispatched a PSR-14 event. Synthetic tenant/correlation pairs remained distinct in both records and events; the scoped command instances differed, and the base logger had no tenant or correlation fields after the scopes closed. This was first exercised with Console v0.1.0 and repeated after upgrading the integrated lock to v0.1.1.

## Correction, quality, and CI

- Corrected only the shipped example bootstrap paths; the Console runtime API and command behavior did not change.
- Added PHPUnit regression `ExampleDistributionTest`; full suite: 41 tests, 139 assertions.
- PHP lint passed; PHPStan maximum reported no errors.
- Composer `validate --strict` and `audit --locked` passed for the package and consumers. Composer 2.11.4 was used via an isolated PHAR whose SHA-256 matched the official download page; the global Composer installation was not changed.
- Code Audit `scan --changed`: 0 findings. Git metadata audit before push/tag: 0 findings.
- CI for the corrective commit: [run 50647072484](https://github.com/gouveatech/console/actions/runs/50647072484), 12/12 jobs green, including PHP 8.1–8.5 on Ubuntu and Windows, optional Core scoped resolution, Code Audit, and Git metadata.

## GitHub releases

- Console `v0.1.0` remains annotated at `830a8df87230c00d36d88d67f570acef825eea94`: [GitHub Release](https://github.com/gouveatech/console/releases/tag/v0.1.0).
- Console `v0.1.1` is annotated at `1d421c420535c74bfa0afd4a0fa612d1ded106f6`: [GitHub Release](https://github.com/gouveatech/console/releases/tag/v0.1.1). Packagist indexes v0.1.1 with source and ZIP dist at the same SHA.

## Encryption and inventory

Claudinho's [Encryption v0.1.0 release report](../../../encryption/docs/mission/GT-FRAMEWORK-010-RELEASE-FINAL.md) records `APROVADO, PUBLICADO E HOMOLOGADO`, 22 functional checks, and source/dist at `4fa56149e2ba85ec2b40e9f30ff6d4aa0fd52310`. The public Packagist p2 index was confirmed against that SHA; cryptographic checks were not repeated by Capivara.

After both public homologations were confirmed, the consolidated catalog was updated at `C:\xampp\htdocs\gouveatech\docs\inventario\CATALOGO-APLICATIVOS-GOUVEATECH.md`. It records Console v0.1.1 as the current homologated release and preserves the published v0.1.0 tag and the existing Logging/Events records.
