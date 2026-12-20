# Testing

Read [`AGENTS.md`](../AGENTS.md) and [`OPERATIONS.md`](OPERATIONS.md) before running tests. All database-dependent tests must use an isolated PostgreSQL test database; never infer safety from `APP_ENV` alone.

## CI regression suite

The GitHub Actions backend workflow runs the PostgreSQL-native regression suite:

```bash
vendor/bin/phpunit -c phpunit.ci.xml.dist --no-coverage
```

It covers the current database/Doctrine baseline, installer safety, authorization, course operations and retired route checks, gradebook, extra fields, update handling, themes, personal-data export, and selected Moodle import/export compatibility boundaries. The test database must be freshly migrated and loaded with fixtures before running this suite.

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


### Dependency audit snapshot (2026-12-17)

- `composer audit --locked --no-interaction`: no security vulnerability advisories found.
- `yarn npm audit --all`: no audit suggestions.
- `composer outdated --direct --no-dev --minor-only` and `--patch-only`: no direct dependencies have a newer release within their current major line. Remaining direct updates are major-version migrations and must be reviewed individually; Symfony 7.4 LTS remains the framework baseline.

### Validated PHP bundle major upgrades

The current compatible major-version baseline includes:

- `doctrine/doctrine-fixtures-bundle` 4.3.1: requires Doctrine Data Fixtures 2.2+, supports ORM 2/3, DBAL 3+, and Symfony 6.4/7/8. Project fixture loaders already declare `: void` and extend the public `Fixture` base class; do not extend internal bundle classes.
- `symfony/monolog-bundle` 4.1.0: requires Monolog 3.12+ and Symfony 7.3+. The application uses `excluded_http_codes` and does not use removed handler types or options from 4.0.
- `vich/uploader-bundle` 3.0.0: requires PHP 8.3+ and Symfony 7.4+. Entity mappings use PHP attributes, not annotations. Custom Asset namers must accept `object|array` and type their mapping argument as `PropertyMappingInterface`; they must reject values that are not `Asset`. No custom storage implementation is registered. `AssetNamerCompatibilityTest` guards these contracts.

Review each package's upstream upgrade notes before changing these constraints again. Keep the application on Symfony 7.4 LTS; do not upgrade the whole framework to Symfony 8 as part of a routine dependency refresh.

### Deferred major migrations

Do not treat the following as routine lockfile refreshes. They need a dedicated migration and focused regression coverage:

- Doctrine DBAL 4 / DoctrineBundle 3 / DoctrineMigrationsBundle 4 are a coordinated platform change. DoctrineBundle 3.4.2 and MigrationsBundle 4.0.1 require DBAL 4; the current tested baseline is DBAL 3.10.7 with ORM 3.8.0.
- Lexik JWT Authentication Bundle 3.x removes `JWTUserToken`; several current controllers, listeners, and subscribers still use that token class. Keep the compatible 2.x line until the authentication-token migration is complete.
- Endroid QR Code 6 removes the legacy `ErrorCorrectionLevelHigh` class and changes the builder API. Current QR-generation code still uses those APIs; migrate all call sites together before upgrading.
- API Platform 5 is a major API/resource-metadata migration. Keep the tested 4.4.12 line until the resource configuration, serializer behavior, and MCP integration are reviewed together.
- Guzzle 8 is not accepted while the application's dependency constraints remain on Guzzle 7; keep the patched 7.19.1 baseline.
- PHPUnit 13 is a separate test-framework migration. Keep the passing PHPUnit 12.5.48 baseline until the full suite and extensions are verified.
- Symfony MCP Bundle 0.15 changes the client/server configuration schema; retain 0.12 until its dedicated configuration migration is implemented.
- Other Composer-reported major candidates remain unapproved pending usage and API review: A2lix Translation Form Bundle 4, BigBlueButton PHP API 3, Gregwar Captcha Bundle 3, Knp Components 5, Laminas Filter 3, ZipStream 3, Web Push 11, Pagerfanta 4, PHPWord 1.4, Sabre VObject 5, simPod UTCDateTime 0.4, Sonata Exporter 3, and Stripe PHP 23. Where source usage is absent, verify runtime/plugin integrations before deciding whether to remove the direct requirement or migrate it.

## Frontend dependency compatibility holds

Do not automatically update `webpack` beyond the current locked 5.111.1 until the installed Symfony Webpack Encore copy-files-loader no longer imports the removed `webpack/lib/dependencies/LoaderDependency` path. Likewise, keep `@babel/preset-env` and `@maxgraph/core` on their current locked versions until their grouped updates pass the production build and compatibility review. Do not bypass Yarn's package-quarantine errors: treat quarantined releases as a supply-chain hold and wait for registry clearance or investigate through the package's official security channel. Dependabot version updates use a 7-day release cooldown to avoid immediately adopting newly published or quarantined releases; GitHub security updates remain immediate and are not delayed by this cooldown.


### Current transitive security holds

- `css-what` is pinned to patched 8.1.0 through a Yarn resolution to address GHSA-4x64-245j-54h4 / CVE-2026-141401. This is a transitive build-tool dependency (`svgo` and `renderkid`), not an application-facing selector API. Because `renderkid` uses the CommonJS `css-select` 4.x chain, the upgrade is guarded by `tests/javascript/css-what-compat.cjs`, which checks selector parsing/stringification, escaped structural delimiters, and the actual `renderkid` CommonJS consumer. The production workflow must pass this test, `yarn npm audit --all`, and the full minified asset build before the resolution is accepted. Re-evaluate the override whenever `renderkid`/`css-select` are upgraded.
- `postcss-selector-parser` 6.0.10 is pinned exactly by `@tailwindcss/typography` 0.5.20. A Yarn resolution upgrades that exact transitive descriptor to 6.1.6 (same major) while preserving the package's API line. Keep the resolution and verify the production asset build after lockfile regeneration.
- Do not dismiss open Dependabot alerts merely because a local package audit is clean. Reconcile each alert with the exact current lockfile entry and only close stale alerts after GitHub has re-evaluated the pushed lockfile.

### Phase 4 integration baseline

Retain the locked SDKs in [the compatibility catalog](PLUGIN_COMPATIBILITY.md) and existing major holds. The plugin suite exercises the current APIs. No package removal is justified by plugin activation state on an uninstalled host. No lockfile change is required for the class aliases or native PostgreSQL fixtures. Keep the online Composer and Yarn checks in both release workflows as applicable.

Use the isolated PostgreSQL setup in CI. The plugin DDL child inherits the configured database base name and Doctrine adds the test suffix. H5P uses two seeded users, one course and transaction-local installation with real keys. Run the normal CI suite with `vendor/bin/phpunit -c phpunit.ci.xml.dist --no-coverage`. Run `node tests/scripts/rtlLti.mjs` with Playwright Chromium or CHROMIUM_PATH for a synthetic launch frame without contacting an external provider.

Phase 5 starts with a restore rehearsal on isolated infrastructure, role-based Persian journeys, external classroom and grade-return acceptance with approved test credentials, concurrent room and quiz load checks, and release rollback verification. No primary installation or automatic plugin activation is included.

### Phase 5 isolated recovery rehearsal

Run `bash tests/scripts/rehearse-restore.sh` from the development checkout with PostgreSQL 18 tools, the test dependencies and an unprivileged OS account. The script starts a private socket-only cluster under a new restricted temporary directory. It verifies the effective Doctrine target, creates the schema and fixtures, archives the test database and a synthetic Persian document, checks SHA-256 digests and restores into a second database. It compares row digests and counts for public tables, sequence last values and document bytes, then checks Doctrine mapping. Exit cleanup stops the temporary cluster and removes its files.

This proves a fixture round trip only. A deployment rehearsal still needs persistent upload and configuration recovery, service cutover, measured downtime at representative scale and authenticated journeys. Never point this script at an existing installation.

### Phase 5.2 fresh installation and enrollment

Run `bash tests/scripts/rehearse-install.sh` as the development account from the checkout with built assets, Composer and JavaScript dependencies and the local Chromium executable in var/pw-review. Linux must support unprivileged user, mount and network namespaces and OverlayFS. The script runs a temporary private PostgreSQL 18 instance, creates a restricted role and mounts a disposable writable layer over the source. It hides the local configuration, cache, uploads, JWT directory and default database socket during the test. The browser only connects to a loopback PHP server in that namespace. Do not run wizardSmoke.mjs against a shared installation.

The browser completes the seven steps from blank environment files, checks the installer lock and signs in with a generated administrator password. The test client then checks login, account creation and course and session enrollment in the installed database. These checks cover separate interactions. They do not establish end-to-end SMS delivery, real provider access or production capacity.

### Phase 5.3 portal and role boundaries

Run the CI suite on the isolated PostgreSQL fixtures. The focused portal checks are in UserRolesApiSecurityTest, AccessUrlScopeHelperTest, AccessUrlScopeAssignTest and AccessUrlScopeFunctionalTest. Use the child portal's absolute URL for both token issuance and user updates. The Symfony HTTP test client routes these requests in process without contacting a public domain. The denied grant must leave the persisted account unchanged. The main request selects the configured portal, nested requests cannot switch it and a command without a request uses the first portal.

Check managed rows and pagination counts together. Directory queries use Doctrine aliases and mapped property names, while database identifiers in native SQL retain PostgreSQL quoting. Coverage includes URL assignment, user and course visibility, role grants, enrollment, session and attendance access and assessment answers. Proxy host routing and live identity providers need separate deployment checks.

### Fresh install after a code deployment

The isolated installer rehearsal seeds an unusable, read-only production container before opening the wizard. A fresh install must move that cache into a private .before-install-* directory beneath var/cache and recompile the services before schema creation. Fixture services need the schema and are loaded afterwards. Verify the installer lock and administrator login. Overlapping final submissions must not start a second installation. A populated target must be preserved. Investigate the earliest PHP exception before retrying and back up any partial database before operator-approved recovery.
