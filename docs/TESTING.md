# Testing

Read [`AGENTS.md`](../AGENTS.md) and [`OPERATIONS.md`](OPERATIONS.md) before running tests. All database-dependent tests must use an isolated PostgreSQL test database; never infer safety from `APP_ENV` alone.

## CI regression suite

The GitHub Actions backend workflow runs the PostgreSQL-native regression suite:

```bash
vendor/bin/phpunit -c phpunit.ci.xml.dist --no-coverage
```

It covers the current database/Doctrine baseline, installer safety, authorization, course and forum operations, gradebook, extra fields, update handling, themes, personal-data export, and selected Moodle import/export compatibility boundaries. The test database must be freshly migrated and loaded with fixtures before running this suite.

## Full inherited suite

The unfiltered inherited suite remains available with `vendor/bin/phpunit --no-coverage`. It currently contains thousands of legacy cases outside the CI regression gate. Those cases are being ported to the PostgreSQL-native schema and current Symfony/Doctrine APIs incrementally; expand the CI suite as each area is characterized and passes independently.

## Clean-checkout prerequisites

The Symfony translator is configured to read both `translations/` and `var/translations/`. The latter is a runtime directory and must exist before Composer auto-scripts run. It is retained in source control with `var/translations/.gitkeep`, and CI also creates it explicitly before `composer install`. If a clean-checkout Composer install fails on this path, fix the directory/bootstrap contract rather than disabling Composer scripts.

The production asset workflow uses the repository-pinned Yarn 4.19.0 binary and `yarn.lock`. The jqGrid frontend entry imports `free-jqgrid/css/ui.jqgrid.css`, which is the stylesheet shipped by the locked `free-jqgrid` package; do not reintroduce a Bootstrap-specific filename unless the selected package actually contains it and the resulting UI is verified.


## Installer demo fixtures required by regression tests

The CI regression suite characterizes legacy behavior against the two installer demo courses (`AIACT` and `USINGLIVELMS`). Their Moodle backup archives under `src/CoreBundle/Resources/fixtures/courses/` are test inputs and must be committed. The root-level `/courses/` ignore rule must remain anchored; an unanchored `courses` pattern also hides the nested source fixture directory and silently causes the demo fixture loader to skip both courses. CI prepares `var/templates/` because Twig's configured override path must exist in a clean checkout.


## Installer database connection tests

`InstallerDatabaseSystemsTest` must obtain host, port, user, password, and the suffixed test database name from the active Symfony test connection. Do not hard-code `/var/run/postgresql` or the development database name: GitHub Actions exposes PostgreSQL as a TCP service, while the development host may use a local socket. These tests must never connect to the primary `livelms` database.


## Dependency baseline and security audit

The application baseline is Symfony 7.4, including transitive Symfony components. Keep components such as error-handler, filesystem, finder, process, routing, type-info, and var-exporter on 7.4; do not accept a dependency-group resolution that mixes Symfony 8 components into this application. The current `symfony/mcp-bundle` 0.12 configuration is not compatible with the 0.15 clients/servers schema and is intentionally excluded from automatic updates until a dedicated migration is implemented.

Run `composer audit --locked` after dependency changes. A high-severity Guzzle advisory affecting versions below 7.19.1 was resolved by locking the direct dependency to `^7.19.1`; the current audit result must remain clean. If Packagist cannot refresh its index because of a network timeout and Composer falls back to cached advisory metadata, record that limitation and rerun the audit when Packagist is reachable; a cached clean result is not a definitive current-feed check.


## Frontend dependency compatibility holds

Do not automatically update `webpack` beyond the current locked 5.111.1 until the installed Symfony Webpack Encore copy-files-loader no longer imports the removed `webpack/lib/dependencies/LoaderDependency` path. Likewise, keep `@babel/preset-env` and `@maxgraph/core` on their current locked versions until their grouped updates pass the production build and compatibility review. Do not bypass Yarn's package-quarantine errors: treat quarantined releases as a supply-chain hold and wait for registry clearance or investigate through the package's official security channel. Dependabot version updates use a 7-day release cooldown to avoid immediately adopting newly published or quarantined releases; GitHub security updates remain immediate and are not delayed by this cooldown.


### Current transitive security holds

- `css-what` is pinned to patched 8.1.0 through a Yarn resolution to address GHSA-4x64-245j-54h4 / CVE-2026-141401. This is a transitive build-tool dependency (`svgo` and `renderkid`), not an application-facing selector API. Because `renderkid` uses the CommonJS `css-select` 4.x chain, the upgrade is guarded by `tests/javascript/css-what-compat.cjs`, which checks selector parsing/stringification, escaped structural delimiters, and the actual `renderkid` CommonJS consumer. The production workflow must pass this test, `yarn npm audit --all`, and the full minified asset build before the resolution is accepted. Re-evaluate the override whenever `renderkid`/`css-select` are upgraded.
- `postcss-selector-parser` 6.0.10 is pinned exactly by `@tailwindcss/typography` 0.5.20. A Yarn resolution upgrades that exact transitive descriptor to 6.1.6 (same major) while preserving the package's API line. Keep the resolution and verify the production asset build after lockfile regeneration.
- Do not dismiss open Dependabot alerts merely because a local package audit is clean. Reconcile each alert with the exact current lockfile entry and only close stale alerts after GitHub has re-evaluated the pushed lockfile.
