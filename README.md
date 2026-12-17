<div align="center">

<img src="https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/public/documentation/livelms-logo.svg" alt="LiveLMS" width="88" height="88" />

# LiveLMS

### A PostgreSQL-first learning platform built for modern digital education

**One platform for courses, learners, instructors, assessments, collaboration, and integrations.**

[![Backend CI](https://github.com/MASolutionExpert/LiveLMS/actions/workflows/ci.yml/badge.svg)](https://github.com/MASolutionExpert/LiveLMS/actions/workflows/ci.yml)
[![Production assets](https://github.com/MASolutionExpert/LiveLMS/actions/workflows/production-build.yml/badge.svg)](https://github.com/MASolutionExpert/LiveLMS/actions/workflows/production-build.yml)
[![License: GPL-3.0-or-later](https://img.shields.io/badge/License-GPL--3.0--or--later-blue.svg)](LICENSE)
[![Database: PostgreSQL](https://img.shields.io/badge/Database-PostgreSQL-4169E1.svg?logo=postgresql&logoColor=white)](https://www.postgresql.org/)
[![PHP](https://img.shields.io/badge/PHP-8.5-777BB4.svg?logo=php&logoColor=white)](https://www.php.net/)
[![Symfony](https://img.shields.io/badge/Symfony-7.4-000000.svg?logo=symfony&logoColor=white)](https://symfony.com/)

[Overview](#overview) · [Capabilities](#platform-capabilities) · [Technology](#technology) · [Development](#development) · [Testing](docs/TESTING.md) · [Architecture](docs/ARCHITECTURE.md) · [Product requirements](docs/PRODUCT_REQUIREMENTS.md) · [Agent onboarding](docs/AGENT_ONBOARDING.md) · [Operations](docs/OPERATIONS.md) · [Security](SECURITY.md)

</div>

---

## Overview

LiveLMS is an actively evolving learning management platform designed to support structured online education and training. Its long-term direction is a secure, modular, API-oriented system with a PostgreSQL-native data layer, a modern web interface, and maintainable deployment and upgrade workflows.

The project is developed as an independent, single-organization product. Its architecture, product requirements, documentation, release process, and future features are governed in this repository. Read [Agent onboarding](docs/AGENT_ONBOARDING.md) for a concise engineering handoff and [Product requirements](docs/PRODUCT_REQUIREMENTS.md) for the intended workflows and acceptance criteria.

> **Development status:** LiveLMS is under active development. The current repository is a working engineering baseline, not a declaration that every subsystem has reached production readiness. Features, installation procedures, and operational guarantees are being reviewed and modernized incrementally.

## Platform capabilities

The current codebase provides a broad foundation for learning and training workflows, including:

- **Learning management:** courses, course content, learning paths, sessions, groups, and learner profiles.
- **Assessment:** quizzes, assignments, grading, gradebooks, surveys, and progress tracking.
- **Administration:** user and course administration, configurable roles, permissions, and reporting.
- **Collaboration:** announcements, forums, messaging, calendars, and shared learning resources.
- **Learning standards:** support for established e-learning interchange and content formats, subject to the capabilities of each module.
- **Integration:** HTTP APIs and integration points for identity, content, conferencing, storage, and external education systems.
- **Internationalization:** multilingual interfaces with RTL support; logical CSS migration is ongoing.

The roadmap will progressively simplify legacy workflows, consolidate the user experience, and prioritize the features required by the product's target deployments.

## Technology

| Layer | Current engineering baseline |
|---|---|
| Backend | PHP 8.5, Symfony 7.4 |
| Persistence | PostgreSQL 18, Doctrine ORM 3 |
| API | API Platform 4 |
| Frontend | Vue 3, TypeScript, Webpack Encore |
| JavaScript runtime | Node.js 26.15, Yarn 4.19 |
| Quality | PHPUnit, Symfony container/YAML lint, dependency validation, frontend build |
| Delivery | GitHub Actions, versioned build artifacts |

PostgreSQL is the only supported application database. MySQL and MariaDB are not supported installation alternatives.

Versions in this table describe the validated development baseline. Before production deployment, use the exact versions and requirements documented for the release being deployed.

## Development

### Prerequisites

A development environment should provide:

- PHP 8.5 with the extensions declared in `composer.json`.
- PostgreSQL 18 or a compatible supported release.
- Composer 2.x.
- Node.js 26.15 and Yarn 4.19.
- Apache or another web server configured to serve the `public/` directory.

### Get the source

```bash
git clone https://github.com/MASolutionExpert/LiveLMS.git
cd LiveLMS
```

### Install dependencies

```bash
composer install
node .yarn/releases/yarn-4.19.0.cjs install --immutable
```

Follow the [first installation guide](docs/INSTALLATION.md#first-installation-on-apache-and-postgresql) for the private Apache setup, PostgreSQL role, filesystem permissions, installer and post-install checks.

Never commit `.env`, credentials, private keys, database dumps, user uploads, generated caches, or production secrets.

### Build frontend assets

Development build:

```bash
node .yarn/releases/yarn-4.19.0.cjs dev
```

Production build:

```bash
node .yarn/releases/yarn-4.19.0.cjs build
```

The `production-build.yml` GitHub Actions workflow runs the production build on a hosted runner, validates the generated manifests, and publishes the compiled assets as a downloadable artifact.

### Run backend tests

```bash
vendor/bin/phpunit -c phpunit.ci.xml.dist --no-coverage
```

Use the test database configured for the local environment. Never point automated tests at a production database.

## Architecture and engineering principles

LiveLMS is being modernized around the following principles:

1. PostgreSQL-native persistence and explicit database migrations.
2. Secure defaults, least-privilege database access, and auditable authorization.
3. Clear separation between domain logic, application services, HTTP interfaces, and presentation.
4. API-first integration without coupling the core product to a single external provider.
5. Reproducible dependency installation and deterministic build workflows.
6. Backward-compatible, reviewable migrations with rollback and backup strategies.
7. Automated tests for security boundaries, critical workflows, and data integrity.
8. Documentation that describes LiveLMS itself, not an external project's development process.

See [Architecture](docs/ARCHITECTURE.md) for the current structure and modernization priorities.

## Project governance

- Product source of truth: this repository and its `main` branch.
- Changes are developed, tested, and released from this repository.
- CI and build automation are maintained under `.github/workflows/`.
- No external source repository is required as a Git remote for normal development.
- Dependencies must be declared, versioned, reviewed, and replaceable where practical.

## License and third-party notices

LiveLMS is distributed under the GNU General Public License, version 3 or later. The repository also contains third-party components governed by their respective licenses. Existing copyright headers, license texts, and required notices must be preserved. See [LICENSE](LICENSE), [license.txt](license.txt), and [NOTICE.md](NOTICE.md).

## Contributing

Read [CONTRIBUTING.md](CONTRIBUTING.md) before submitting changes. Security-sensitive issues should be reported privately as described in [SECURITY.md](SECURITY.md).

---

<div align="center">

**LiveLMS — Learn. Teach. Grow.**

</div>
