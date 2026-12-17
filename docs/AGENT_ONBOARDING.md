# LiveLMS agent onboarding

This page is the fastest route for a new engineering agent to understand the repository and resume work safely.

## 1. Read first

Resume from the [modernization roadmap](MODERNIZATION_ROADMAP.md) before selecting a phase.

1. `AGENTS.md` — mandatory rules and non-negotiable constraints.
2. `docs/PRODUCT_REQUIREMENTS.md` — what product is being built and target workflows.
3. `docs/ARCHITECTURE.md` — current architecture and modernization plan.
4. `docs/OPERATIONS.md` — actual development environment and installation boundaries.
5. `docs/TESTING.md` — how to run tests safely.

## 2. What this project is

LiveLMS is an independent, single-organization LMS platform based on a modernized PHP/Symfony application. It is not a Chamilo fork that tracks an upstream. `MASolutionExpert/LiveLMS` on `main` is the source of truth. PostgreSQL is the only supported database. Persian/RTL, secure access, operator workflows, online classroom integration, and course-scoped assessments are core product requirements.

## 3. Current technical baseline

| Area | Baseline |
|---|---|
| OS on development host | Ubuntu 22.04 |
| PHP | 8.5.x |
| Framework | Symfony 7.4.x |
| ORM / DBAL | Doctrine ORM 3.x / DBAL 3.x |
| Database | PostgreSQL 18.x only |
| API | API Platform 4.x |
| JavaScript | Node.js 26.15.x |
| Package manager | Yarn 4.19.0, repository-pinned binary |
| Frontend | Vue 3 / Webpack Encore |
| Tests | PHPUnit 12.x, Symfony lint, PostgreSQL integration checks |
| Web server | Apache on the development host |

Always inspect installed versions and lockfiles before upgrading. The table is the last documented baseline, not permission to assume versions have not changed.

## 4. Canonical locations

- Server checkout: `/srv/livelms`
- Git remote: `origin` → `https://github.com/MASolutionExpert/LiveLMS.git`
- Main branch: `main`
- Public document root on the development host: `/srv/livelms/public`
- Development installer endpoint previously used for smoke tests: `http://95.38.150.233:8080/main/install/index.php`
- Workflow definitions: `.github/workflows/ci.yml` and `.github/workflows/production-build.yml`
- Product requirements: `docs/PRODUCT_REQUIREMENTS.md` (includes the initial 31-board / ~120-style planning profile and 500–600 attendee live-class target)
- Agent instructions: `AGENTS.md`

Do not put passwords, API keys, OTP secrets, or access tokens in this document. Do not assume a server URL is a production URL; it is a development/test endpoint.

## 5. Critical database/install state

The primary application database on the development host is `livelms`, owned by the restricted application role `livelms_app`. The last verified state before this onboarding update was intentionally **uninstalled and empty (zero application tables)**. The PostgreSQL 18 cluster is the only active database cluster. A separate CI/test database exists for validation.

**Do not install the application, create the first super administrator, seed the primary database, or run migrations against `livelms` unless the user explicitly authorizes that step.** CI and tests must use isolated test databases only. Do not remove the test database used for migration/schema validation.

Re-check the actual state before any operation; this document is a checkpoint, not a substitute for inspection.

## 6. Recent verified engineering work

The modernization work has included:

- independent LiveLMS repository/product rebranding and removal of the upstream-development model;
- PostgreSQL-only Doctrine configuration, migration baseline, PostgreSQL-specific SQL and types, restricted DB role, and SQL regression tripwire;
- PHP 8.5 / Symfony 7.4 / Doctrine 3 / API Platform 4 baseline;
- Node.js 26.15 and pinned Yarn 4.19 toolchain;
- TinyMCE 8 migration and selected frontend dependency updates;
- Composer/Yarn lockfile validation and dependency security checks;
- installer endpoint smoke test and schema safety checks;
- latest fully verified application-code commit `cdceb4b39e211b7dc3c055041b355ae3d20272a7`: backend CI passed with 629 tests / 3,507 assertions; production assets CI passed including `yarn npm audit --all` and the `css-what` 8.1.0 security/compatibility regression test; its artifact contained 1,370 manifest entries and all referenced files. The later `4cc9d9ad0de6fe98dea807ba32290d2b88549427` commit changed operations documentation only. Re-run both workflows on current HEAD before release.
- GitHub Dependabot's latest scheduled update runs (2026-12-17) passed for GitHub Actions, Composer, and Yarn/npm; there were zero open Dependabot alerts and no open pull requests at the last check. Nine npm/Yarn package names reported as GitHub-quarantined remain temporarily excluded in `.github/dependabot.yml`; do not bypass the quarantine.
- The current test-host `.env` is restricted as `sentinelx:www-data` / `0640` so Apache can read it without making it world-readable. The root route redirects to the installer while the main database is empty. See `docs/OPERATIONS.md` before changing permissions or completing installation.
- GitHub workflow definitions for backend CI and production asset build;
- clean-checkout test inputs: tracked installer demo-course archives, plus explicit creation of Twig/translation runtime directories;
- installer database tests use the configured isolated test connection so they work with both local Unix sockets and GitHub Actions TCP services;
- Symfony transitive components are constrained to 7.4, and Guzzle is pinned to the patched 7.19.1 line after a high-severity advisory.

These are historical checkpoints. Re-run checks on the current HEAD before treating them as current release evidence. Earlier GitHub Actions failures exposed missing clean-checkout runtime directories, ignored demo-course backup archives, a nonexistent jqGrid stylesheet path, and installer tests hard-coded to a local PostgreSQL Unix socket. These failure modes are documented in `docs/TESTING.md`; keep their fixes and regression checks intact.

## 7. Standard commands

```bash
# inspect repository state
cd /srv/livelms
git status --short
git branch --show-current
git remote -v

# backend validation
composer validate --no-check-publish --no-interaction
composer check-platform-reqs
php bin/console lint:yaml config .github --parse-tags
php bin/console lint:container --env=dev --no-interaction
php bin/console lint:container --env=prod --no-interaction
vendor/bin/phpunit -c phpunit.ci.xml.dist --no-coverage

# frontend validation
node --version
node .yarn/releases/yarn-4.19.0.cjs --version
node .yarn/releases/yarn-4.19.0.cjs install --immutable
node .yarn/releases/yarn-4.19.0.cjs build

# synchronization verification
 git rev-parse HEAD
 git ls-remote origin refs/heads/main
```

Never run database-dependent tests with the primary database URL. Follow `docs/TESTING.md` for isolated PostgreSQL setup.

## 8. GitHub Actions and release expectations

- Backend CI must run on pushes to `main`, pull requests targeting `main`, and manual dispatch.
- Production asset workflow must install from the immutable Yarn lockfile, build minified assets on a hosted runner, validate the manifest, and upload an artifact.
- A green local test is not a substitute for a green GitHub Actions run on the exact published commit.
- A green asset build is not a deployment. Artifact publication, server deployment, and production installation are separate operations.
- Review Dependabot major upgrades manually. Never merge a major update only because it is the newest version.

## 9. First task checklist for a new agent

Before modernization, read the [behavior baseline](BEHAVIOR_BASELINE.md) and [module inventory](LEGACY_INVENTORY.md).

- [ ] Read all six documents listed in section 1.
- [ ] Inspect `git status`; do not overwrite uncommitted work.
- [ ] Compare local HEAD with `origin/main`.
- [ ] Inspect the latest GitHub Actions runs and read failed job logs.
- [ ] Re-check PostgreSQL cluster, database emptiness, and disk/RAM before expensive work.
- [ ] Confirm the target database is not the primary `livelms` before tests/migrations.
- [ ] Make one focused change, add tests, run relevant checks, then document and synchronize it.
