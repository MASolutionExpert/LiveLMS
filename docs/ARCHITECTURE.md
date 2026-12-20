# LiveLMS architecture

Before making architectural changes, read [Product requirements](PRODUCT_REQUIREMENTS.md), [Agent onboarding](AGENT_ONBOARDING.md), and the mandatory repository rules in [`../AGENTS.md`](../AGENTS.md). Product requirements describe intended behavior; this document describes technical boundaries and modernization strategy.

## Product boundary

LiveLMS is a single-organization LMS product. Multi-tenancy is not a current requirement and must not be introduced as an architectural default. The required operator, learner, online-class, assessment, Persian/RTL, and authentication workflows are specified in `PRODUCT_REQUIREMENTS.md`.

LiveLMS is the product boundary and source of truth. Product requirements, technical decisions, CI, releases, and documentation are maintained in this repository. Runtime behavior must not depend on a developer's personal checkout or on an external source repository being configured as a Git remote.

## Current application layers

The current engineering baseline is a PHP application built on Symfony, Doctrine ORM, API Platform, and a Vue-based frontend. The application still contains legacy modules and compatibility layers. They are being reviewed and extracted behind explicit interfaces rather than being renamed or deleted indiscriminately.

### Persistence

- PostgreSQL is the sole supported database engine.
- Schema changes must be delivered through reviewed migrations.
- Application database roles must not have superuser privileges.
- Tests must use an isolated database and must never mutate production data.
- SQL and ORM mappings must be PostgreSQL-native; do not introduce MySQL/MariaDB fallbacks.

### Backend

- Keep HTTP controllers thin.
- Put business rules in domain/application services.
- Validate input at boundaries and enforce authorization server-side.
- Use parameterized database operations.
- Avoid introducing new global state or new legacy-style procedural APIs.

### Frontend

- Vue components should be modular and typed where practical.
- Keep API contracts explicit.
- Preserve accessibility, responsive layouts, and RTL behavior.
- Build assets reproducibly through the pinned Node/Yarn toolchain.

## Modernization sequence

1. Establish independent repository identity, metadata, documentation, and runtime paths.
2. Inventory inherited namespaces, package dependencies, configuration keys, routes, and database identifiers.
3. Replace external project-specific dependencies with maintained alternatives or first-party modules.
4. Introduce stable LiveLMS namespaces and service boundaries with compatibility tests.
5. Modernize legacy frontend and PHP modules incrementally.
6. Add complete CI for unit, integration, static-analysis, security, and production-build checks.
7. Deliver a reproducible installer, upgrade process, backup/restore tooling, and release artifacts.

Each phase must be independently testable. Automated renames are acceptable only when followed by reference audits, compatibility review, and executable regression tests; textual replacement alone is not a migration strategy.

## Runtime environments

Local development, CI, test, and production must use separate configuration and database credentials. Secrets belong in environment-specific secret stores and must never be committed.

## Decision records

Significant architectural changes should be recorded under `docs/decisions/` with context, decision, consequences, and migration strategy.

## RTL modernization status

Persian localization and right-to-left rendering remain supported requirements. The legacy interface and vendored plugins still contain physical-direction CSS declarations. The optional `tests/scripts/check-rtl-classes.cjs` audit currently reports 2,233 occurrences across 272 files; this is technical debt, not a clean bill of health. Convert LiveLMS-owned components incrementally to logical CSS properties and keep third-party/vendor assets isolated. Do not apply a blind global replacement because some physical alignment is intentional for numbers, media controls, or embedded content.

## Native course and administration screens

Use the existing Vue course tools grid, account pages and administration menus. Keep a single authenticated navigation flow. The online class action opens CourseMeetings inside CourseHome, with permissions enforced by PlugNmeetController. No alternate dashboard or duplicate course directory should be introduced.

Social groups and discussion forums are retired. Personal data, consent, profile and skills remain account features. Normal teaching classes must remain available. Historical discussion resources may exist on upgraded databases. Keep them out of generic resource reads, course creation, scheduling and reporting. FormerDiscussionFixtures is registered only in the test environment to exercise legacy data. Removing physical tables requires a separate reviewed migration covering linked grades, learning paths, files and imported records.
