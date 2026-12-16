# LiveLMS installation status

LiveLMS is currently in active development. A supported, repeatable production installer and upgrade process are part of the project roadmap and are not yet declared production-ready.

## Development environment

The validated development baseline is:

- Ubuntu Linux (the current engineering host runs Ubuntu 22.04).
- PHP 8.5 with the extensions required by `composer.json`.
- PostgreSQL 18.
- Composer 2.x.
- Node.js 26.15.x and Yarn 4.19.x.
- Apache with the document root set to the repository's `public/` directory.

## Development setup

1. Clone the LiveLMS repository.
2. Install PHP dependencies with `composer install`.
3. Install frontend dependencies with `yarn install --immutable`.
4. Create a dedicated PostgreSQL database and a non-superuser application role.
5. Copy `.env.dist` to `.env` and set the PostgreSQL connection values and application secrets.
6. Build assets with `yarn dev` for local development or `yarn build` for production assets.
7. Complete the web installer only when the target environment and database have been explicitly prepared.

Do not use the PostgreSQL superuser as the application role. Do not reuse the development or test database for production.

## Production deployment

Production deployment is intentionally not documented as a copy/paste procedure yet. The installer, upgrade path, backup/restore process, filesystem permissions, web-server templates, and release artifact deployment must be finalized and tested together before a production installation guide is published.
