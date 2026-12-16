# LiveLMS engineering instructions

## Product identity

- This repository is LiveLMS and is the sole product source of truth.
- Do not treat another LMS repository as an upstream or development dependency.
- Use LiveLMS terminology in new code, documentation, UI, logs, workflows, and examples.
- Preserve historical copyright headers and third-party license notices. Product rebranding does not authorize removal of attribution.

## Architecture

- PostgreSQL is the only supported database.
- Keep domain/application logic separate from HTTP and presentation layers.
- Prefer explicit services, typed interfaces, dependency injection, and parameterized SQL.
- New code must not expand legacy procedural patterns or introduce new global state.
- Use migrations for schema changes; never silently drop or recreate production data.
- Enforce authorization server-side and protect state-changing requests.
- Preserve RTL, localization, accessibility, and responsive behavior.

## Safe execution

- Inspect the working tree and relevant code before editing.
- Never overwrite `.env`, `.env.local`, secrets, user uploads, or production data.
- Never run destructive database commands against the primary database.
- Run focused tests first, then the broad relevant suite.
- Do not claim a test, build, deployment, or migration succeeded without checking its result.
- Do not commit or push unless the user explicitly asks for repository publication.

## Current validated baseline

- PHP 8.5
- Symfony 7.4
- PostgreSQL 18
- Node.js 26.15
- Yarn 4.19
- Vue 3 / API Platform 4 / Doctrine ORM 3

Use compatible stable versions and update lockfiles with dependency changes. Do not perform blind major upgrades.

## Required completion report

For each substantial task, report changed areas, commands/tests executed, pass/fail results, unresolved risks, and whether any remote repository or database state changed.
