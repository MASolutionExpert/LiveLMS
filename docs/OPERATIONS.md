# LiveLMS development and operations runbook

## Development host

The current engineering/test host uses Ubuntu 22.04, Apache, PHP 8.5, Node.js 26.15, Yarn 4.19, and PostgreSQL 18. The project checkout is `/srv/livelms`; Apache's project document root is `/srv/livelms/public`. The test endpoint previously used for installer smoke tests is `http://95.38.150.233:8080/main/install/index.php`. This endpoint is a development/test endpoint, not a production deployment declaration.

Use the existing checkout as the working tree. Keep source, tests, and generated state in their intended locations. Do not create a second active checkout that can diverge from the canonical project.

### Apache environment-file access

The development Apache worker runs as `www-data`. Symfony must be able to read the project `.env` file to boot the application. Keep the file restricted as `sentinelx:www-data` with mode `0640` (or an equivalently narrow ACL); never make it world-readable (`0644`/`0777`) and never print its contents. Verify access without reading the file with `sudo -u www-data test -r /srv/livelms/.env`. The web root redirects to `/main/install/index.php` while the primary database is still uninstalled/empty; that redirect is expected and is not proof of a completed installation.

## Database topology and safety

- PostgreSQL 18 is the only supported engine and the only active cluster in the documented host setup.
- Main application database: `livelms`.
- Application role: `livelms_app`, restricted and non-superuser.
- Test/validation databases are separate and must remain isolated from the primary database.
- The main database was intentionally left empty before first installation. Preserve that state until the user explicitly approves installation and initial administrator creation.
- Never run `doctrine:schema:create`, `doctrine:migrations:migrate`, fixtures, `DROP`, `TRUNCATE`, or installer finalization against the primary database without explicit approval.

Before a database operation, inspect the effective environment variables and resolved Doctrine connection. Do not assume `APP_ENV=test` alone guarantees isolation.

## Installation boundary

The installer is expected to be repeatable and safe. It must:

- support PostgreSQL only;
- validate connection and required extensions;
- refuse to initialize over a populated schema unless a separately designed, explicitly confirmed upgrade path is selected;
- never drop a populated schema or delete application data as an automatic repair;
- create the first super administrator only through an explicit first-run setup flow;
- keep database credentials and secrets out of logs and browser responses.

The installer endpoint has previously returned HTTP 200, but that is only an HTTP smoke test. It does not prove a complete installation. The actual first installation and super-admin creation have not been authorized and must not be performed autonomously.

## Backup and update procedure (required before production use)

A production update must not be considered ready until the release tooling implements and tests this sequence:

1. Verify the target release, repository commit, supported PHP/extensions, PostgreSQL version, free disk space, and maintenance mode.
2. Create a timestamped database backup and a backup of required persistent files/uploads/configuration. Store backups outside the web root with restrictive permissions.
3. Verify backup integrity and periodically test restore to an isolated database/host.
4. Fetch the exact signed/tagged release or pinned commit from `origin`; do not deploy an arbitrary working tree.
5. Install PHP and JS dependencies reproducibly from lockfiles; build or retrieve the matching production asset artifact.
6. Run preflight checks and migrations as a restricted migration identity where practical. Do not silently drop data.
7. Warm caches, run health checks and critical smoke tests, then reopen traffic.
8. If health checks fail, enter maintenance mode and execute the documented restore/rollback procedure. Do not attempt an improvised destructive rollback.
9. Record release SHA, backup IDs, migration versions, test results, and operator/time in the deployment log.

This is the required operational design. Do not claim a complete automated updater exists until the installer/update scripts and restore tests prove it.

## GitHub source of truth

- Repository: `MASolutionExpert/LiveLMS`
- Branch: `main`
- Remote: `origin`
- No upstream remote is required. Do not add a Chamilo upstream.
- The server checkout must match `origin/main` after a publication task. Verify both SHA values and a clean worktree.

## CI workflows

### Backend CI — `.github/workflows/ci.yml`

Expected checks: PostgreSQL 18 service, restricted test role/database, schema and migration validation, fixture load, Composer validation/platform checks, YAML and Symfony container lint, PHPUnit, and patch whitespace check.

### Production assets — `.github/workflows/production-build.yml`

Expected checks: pinned Node/Yarn, immutable dependency installation, JavaScript advisory audit, security-sensitive `css-what` compatibility regression test, minified production build, manifest validation, and upload of `public/build/` as a versioned GitHub Actions artifact.

Both workflows must pass on the exact commit intended for release. Read logs for failures; do not mask missing files or dependency errors by disabling validation.

### Syncing a production asset artifact to the test host

The production-assets workflow creates an artifact named `livelms-production-assets-<commit-sha>`; it does not deploy automatically. To sync it to the test host, download the artifact for the exact `origin/main` SHA, validate `manifest.json` and `entrypoints.json`, and verify every manifest-referenced file exists. Copy the artifact contents to a temporary directory, move the current `/srv/livelms/public/build` to a timestamped backup under `/srv/livelms/var/backups/`, then atomically move the validated artifact into `public/build`. Verify the installer page and representative CSS/JS URLs return HTTP 200. Never deploy an artifact from a different commit, and keep the previous build backup until the smoke test is complete. Generated assets remain untracked; do not commit them.

## Resource constraints

The development host has previously been operated with approximately 4 GiB RAM and a 29 GiB disk. Production Webpack builds can exceed the host's available memory; use GitHub-hosted runners for production builds rather than risking OOM on the live development host. Preserve production cache and database backups. Check available disk space before Composer/Yarn operations and avoid unnecessary duplicate dependency trees.

## Secrets and access

GitHub CLI authentication is held in the server user's configuration and must never be printed or copied. GitHub Actions uses its job token with the minimum required permissions. Store SMS, classroom-provider, mail, storage, and other integration credentials in environment/secret storage, never in source files or docs.

## Dependency update automation

Dependabot checks GitHub Actions, Composer, and Yarn/npm dependencies weekly. Non-breaking updates are grouped and major updates are deliberately excluded from automatic PR creation. Some npm/Yarn package candidates were explicitly reported by GitHub Dependabot as quarantined (`YN0016: all versions satisfying the requested range are quarantined`). Those package names are temporarily excluded in `.github/dependabot.yml`; do not bypass GitHub's quarantine by changing registries or disabling integrity checks. Re-evaluate the exclusions when GitHub clears the quarantine, and use the normal immutable install, audit, CI, and production build gates before updating.

See [managed installer HTTPS](INSTALLER_HTTPS.md) for the optional Caddy domain approval, proxy, verification and rollback process.
