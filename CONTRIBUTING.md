# Contributing to LiveLMS

Thank you for helping improve LiveLMS. This repository is the source of truth for product development.

## Before changing code

1. Read the mandatory repository rules in [AGENTS.md](AGENTS.md), then the [agent onboarding guide](docs/AGENT_ONBOARDING.md) and [product requirements](docs/PRODUCT_REQUIREMENTS.md).
2. Read [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).
3. Check existing tests and interfaces before changing behavior.
4. Keep changes focused and explain the product or engineering problem they solve.
5. Do not introduce MySQL or MariaDB compatibility paths; PostgreSQL is the only supported database.
6. Preserve existing license and copyright notices.

## Development checks

Run the relevant checks before submitting a change:

```bash
composer validate --no-check-publish --no-interaction
composer check-platform-reqs
node .yarn/releases/yarn-4.19.0.cjs install --immutable
node .yarn/releases/yarn-4.19.0.cjs build
vendor/bin/phpunit -c phpunit.ci.xml.dist --no-coverage
```

The full inherited test suite is available separately with `vendor/bin/phpunit --no-coverage`; see [Testing](docs/TESTING.md) for its current migration status.

For database-dependent tests, use an isolated PostgreSQL test database. Never run destructive test commands against a production database.

## Code expectations

- Validate and authorize every state-changing operation on the server.
- Use parameterized SQL and explicit transaction boundaries.
- Add regression tests for bug fixes.
- Add migration tests for schema changes.
- Keep frontend components accessible, responsive, and RTL-compatible.
- Do not commit generated caches, build secrets, local environment files, uploads, or database dumps.
- Update documentation when changing setup, configuration, APIs, security behavior, or operator workflows.

## Pull requests

A pull request should include:

- A concise problem statement and implementation summary.
- Relevant tests and their results.
- Migration and deployment notes when applicable.
- Screenshots for material user-interface changes.
- Known limitations or follow-up work.

## Security issues

Do not disclose exploitable vulnerabilities in public issues. Follow [SECURITY.md](SECURITY.md).
