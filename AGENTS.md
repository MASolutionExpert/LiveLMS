# LiveLMS — repository-wide agent instructions

This file is the mandatory entry point for every human or AI contributor. Read it before changing code, then follow the linked product, architecture, operations, and testing documents.

## 1. Product identity and repository boundary

- Product name: **LiveLMS**. Canonical repository: `MASolutionExpert/LiveLMS`; canonical branch: `main`.
- This is an independent product repository. There is no Chamilo upstream, no upstream synchronization, and no requirement to preserve a working relationship with another LMS repository.
- Never add an `upstream` remote or import upstream changes. `origin` is the authoritative GitHub repository.
- Use LiveLMS names for all new namespaces, packages, UI, logs, docs, workflows, installer text, and examples.
- Historical source attribution, copyright headers, third-party notices, and license obligations must remain intact. Do not perform blind global renames; retain only compatibility code needed to read supported legacy data/formats and document why it remains.

## 2. Read these documents first

1. [`docs/AGENT_ONBOARDING.md`](docs/AGENT_ONBOARDING.md) — fast orientation, current state, first tasks.
2. [`docs/PRODUCT_REQUIREMENTS.md`](docs/PRODUCT_REQUIREMENTS.md) — product goals, actors, workflows, security and acceptance criteria.
3. [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) — architecture and modernization rules.
4. [`docs/OPERATIONS.md`](docs/OPERATIONS.md) — development server, installation boundary, backups, GitHub release/build process.
5. [`docs/TESTING.md`](docs/TESTING.md) — test commands, isolated database rules, known coverage gaps.
6. [`CONTRIBUTING.md`](CONTRIBUTING.md) and [`SECURITY.md`](SECURITY.md) — contribution and security requirements.

When a document conflicts with executable configuration or code, do not silently assume either is correct: inspect both, determine the actual behavior, update the authoritative decision/document, and add a test where practical.

## 3. Product requirements that must not regress

- Single-organization deployment. Do not introduce multi-tenancy as a default architectural assumption.
- Persian language and RTL are first-class requirements, alongside localization, accessibility, and responsive layouts.
- Provide a secure super-administrator experience for system configuration, users, roles/permissions, integrations, operational status, and audit/log visibility. Operators must use scoped application interfaces; do not make routine operators dependent on unrestricted framework/admin internals.
- The target course workflow includes operator-managed course creation and enrollment, controlled learner access, online class/webinar entry, and course-scoped assessments with answer-key-based automatic grading where the question type supports it.
- Controlled access is expected to support operator-imported/approved learner identifiers (initially phone numbers) and OTP authentication. A learner must see only courses in which they are enrolled or otherwise explicitly authorized.
- Online classroom integration is provider-neutral at the core. plugNmeet is the current preferred integration target; keep provider credentials and API configuration server-side and never expose secrets to browsers. Treat the integration as incomplete until end-to-end tests prove it.
- See `docs/PRODUCT_REQUIREMENTS.md` for the detailed requirements and explicit implementation-status distinctions. Do not describe planned behavior as already implemented.

## 4. Technical baseline and hard constraints

- Backend: PHP 8.5, Symfony 7.4, Doctrine ORM 3, API Platform 4. Keep transitive Symfony components aligned to 7.4 as well; do not let Composer resolve Symfony 8 components into this Symfony 7.4 application.
- Database: PostgreSQL 18 is the only supported application database. No MySQL/MariaDB fallback, dual database abstraction, or compatibility shim may be introduced.
- Frontend: Vue 3, TypeScript where practical, Webpack Encore.
- Runtime/toolchain baseline: Node.js 26.15.x and the repository-pinned Yarn 4.19.0 at `.yarn/releases/yarn-4.19.0.cjs`.
- Composer dependencies are locked in `composer.lock`; JavaScript dependencies are locked in `yarn.lock`. Use immutable/reproducible installs in CI.
- Prefer the latest stable compatible release, not an unreviewed major version. Major upgrades require compatibility analysis, migration notes, lockfile updates, and tests. Keep `symfony/mcp-bundle` on the current 0.12 line until `config/packages/mcp.yaml` is migrated to the 0.15+ clients/servers schema and covered by tests; Dependabot major/minor labels alone do not prove compatibility.
- PostgreSQL SQL must be native and parameterized. Use explicit migrations for schema changes. The application role must remain least-privileged and must never be a PostgreSQL superuser.

## 5. Security, data safety, and operational invariants

- Enforce authorization on the server for every protected resource and state-changing action. UI hiding is not authorization.
- Use secure password hashing, OTP expiry/replay protection, authentication throttling, CSRF protection where applicable, safe sessions, validated uploads, and audit trails for privileged actions.
- Keep secrets in environment/secret stores. Never print, commit, copy into docs, or expose `.env`, tokens, private keys, passwords, real phone numbers, or learner data.
- Never overwrite local environment files, user uploads, production data, or secret material during a code update. Prefer a low-cost single-server deployment initially; do not require a multi-node orchestrator unless capacity tests justify it.
- Preserve inherited and third-party licenses. Use a permissive license for new project-owned code only where rights permit; never relicense inherited code without review.
- Never run destructive schema/database commands against the primary database. Tests must use an explicitly isolated test database.
- Never run the first production installation, create the initial super-admin, seed production data, or migrate the primary database without explicit user authorization.
- Back up before any production migration or upgrade. Document restore verification, not just backup creation.

## 6. Engineering workflow

1. Inspect `git status`, current branch, remotes, and the relevant code before editing.
2. Work in the existing `/srv/livelms` checkout on the authorized development server when that environment is available; do not create an untracked parallel copy or deploy a different source tree.
3. Make the smallest coherent change and add regression tests. Do not solve build failures by skipping tests or weakening checks.
4. Keep the installer demo-course archives under `src/CoreBundle/Resources/fixtures/courses/` tracked; the root `/courses/` ignore pattern must stay anchored. Keep clean-checkout Twig and translation runtime directories present.
5. Run focused tests first, then relevant full checks. Check actual exit codes and logs.
6. Validate YAML, Symfony containers, Composer platform requirements, frontend immutable install/build, PHP syntax, and `git diff --check` as relevant.
7. Keep the server checkout, Git commit, and `origin/main` synchronized. Before claiming synchronization, compare `git rev-parse HEAD` with `git ls-remote origin refs/heads/main` and confirm a clean worktree.
8. GitHub Actions are release gates, not decorative badges. Inspect failed job logs, fix root causes, and verify a successful run on the exact published commit. Do not call a local development build a production build.
9. Do not blindly retry failures caused by deterministic code/config errors. Rerun only after correcting the cause or when evidence shows a transient runner failure.
10. Do not blindly merge Dependabot major-version PRs. Review compatibility and CI first.

## 7. Git and publication rules

- `origin/main` is the canonical published source. No Chamilo upstream remote is needed or permitted for routine work.
- Never force-push `main`, rewrite published history, or discard another contributor's changes without explicit approval.
- Commit/push only when the user has authorized repository publication. This project has an explicit standing request to complete and synchronize the GitHub work for the current modernization task.
- Keep generated production assets as CI artifacts unless a release policy explicitly requires committing them.

## 8. Definition of done and reporting

A substantial task is complete only when code, tests, documentation, and server/GitHub state agree. Report:

- changed files and behavior;
- commands and tests run, including pass/fail counts;
- exact commit SHA and remote synchronization status;
- GitHub Actions run URLs and conclusions for the exact commit;
- production artifact name/ID and availability, if built;
- database/install state and any actions deliberately not performed;
- remaining risks and known technical debt.

Never claim success without tool output proving it. Keep product status explicit: implemented, partially implemented, planned, or unverified.

## Dependency and compatibility policy

- Tested platform baseline: PHP 8.5, Symfony 7.4 LTS, PostgreSQL 18, Doctrine ORM 3.x, Doctrine DBAL 3.x, API Platform 4.4, Node.js 26.15.0, and Yarn 4.19.0. Keep all Symfony components on the 7.4 line; do not mix Symfony 8 components into this application as part of routine updates.
- Prefer the newest stable patch/minor release within the tested major line. A newer major version is not automatically a better choice.
- Before a major upgrade, read upstream upgrade notes, inspect the project's actual use of removed APIs/configuration, check all Composer/Yarn constraints, add focused regression tests, run the full backend suite and production asset workflow, and record the migration/hold decision in `docs/TESTING.md`.
- Current deliberate major-version holds are documented in `docs/TESTING.md`: Doctrine DBAL 4 with DoctrineBundle 3/MigrationsBundle 4, Lexik JWT 3, Endroid QR Code 6, API Platform 5, Guzzle 8, PHPUnit 13, and Symfony MCP Bundle 0.15. Do not bypass these holds without completing the relevant migration.
- After PHP dependency changes, run `composer audit --locked`; after frontend dependency changes, run `yarn npm audit --all` and the complete production asset build. A cached Composer advisory result is not definitive when Packagist cannot be reached.

## Native feature changes

Start with the existing domain model, database mappings and server authorization. Reuse existing tables where appropriate. Include PostgreSQL migrations for schema changes. Implement the actual operation and verify persistence before wiring it to the original Vue components, menus, forms and routes. Never replace a requested native change with a parallel dashboard, intercepted URL, redirect or cosmetic placeholder. Keep unrelated course tools intact. For feature removal, trace and retire dedicated backend, API, settings, database and UI paths, preserving shared dependencies. Verify the original click path and direct authorization with tests.
