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

## First installation on Apache and PostgreSQL

Use this procedure on a fresh, isolated staging host before approving a production release. The web wizard writes its environment file and database in multiple steps. An interrupted install can leave a partial database. Never use an existing installation or populated database as a test target.

### Prepare a private host

1. Pin a commit with passing backend and production asset workflows. Install PHP 8.5 for CLI and Apache with the extensions required by Composer, including pdo_pgsql. Check both SAPIs. Xapian is optional unless enabling Xapian search.
2. Keep the entire virtual host private during setup. Use HTTPS restricted to the installing operator. Set DocumentRoot to /srv/livelms/public with mod_rewrite, FollowSymLinks, AllowOverride All and directory indexing disabled. Keep display_errors off, file_uploads on, session.cookie_httponly on, memory_limit at least 512M, upload_max_filesize and post_max_size at least 100M. Allow 300 seconds for setup. Do not send passwords over a public HTTP connection.
3. On PostgreSQL 18, create a dedicated login and empty database. In psql as the database operator run the following, choosing your own names. Use a password prompt.

```sql
CREATE ROLE livelms_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE;
\password livelms_app
CREATE DATABASE livelms_prod OWNER livelms_app;
```

The login needs CONNECT to the postgres maintenance database and permission to create the trusted citext extension in its own database. Restrict PostgreSQL to the application host. Keep a verified restore point for any existing environment before a release.

### Prepare a new checkout

Run as the deployment owner from the repository root. Stop on any error. The example uses Apache user www-data. The wizard rebuilds .env from .env.dist, so never put credentials to preserve in this bootstrap file. Do not use database overrides in .env.local.

```bash
set -eu
test ! -e .env
test ! -e .env.local
test ! -e config/jwt/private.pem
test ! -e config/jwt/public.pem
umask 0027
for name in authentication settings_overrides plugin
do
  test ! -e "config/$name.yaml"
  install -m 0640 "config/$name.dist.yaml" "config/$name.yaml"
  sudo chgrp www-data "config/$name.yaml"
done
sed 's/{{APP_INSTALLED}}/0/' .env.dist > .env
sudo chgrp www-data .env
chmod 0660 .env
sudo install -d -o www-data -g www-data -m 0700 config/jwt
umask 0022
mkdir -p var/cache var/log var/upload var/templates var/translations
APP_ENV=prod APP_DEBUG=0 composer install --prefer-dist --no-interaction
composer check-platform-reqs
sudo chgrp -R www-data var/cache var/log var/upload
sudo chmod -R g+rwX,o-rwx var/cache var/log var/upload
sudo chmod g+s var/cache var/log var/upload
sudo -u www-data test -r vendor/autoload.php
sudo -u www-data test -r var/themes
```

Ensure the deployment group or a read-only ACL lets www-data traverse the checkout and read source, dependencies, public assets and bundled themes. Keep the project root and config directory owned by the deployment user. Only config/jwt and .env require temporary write access during initial setup. The runtime trees need ongoing writes. Never make the whole repository writable by Apache.

Extract the exact commit's livelms-production-assets artifact into public/build using the validation and rollback procedure in [Operations](OPERATIONS.md#syncing-a-production-asset-artifact-to-the-test-host). Alternatively build in a clean release directory using Node 26.15 and the pinned Yarn 4.19.0 with install --immutable followed by build. Avoid rebuilding in an active public/build directory.

### Install and verify

Open /main/install/index.php on the private virtual host. Choose the language, inspect each requirement, accept the license, test the dedicated PostgreSQL connection, set a unique administrator and password, review the platform URL, language, timezone, mail and registration policy, then confirm the database name before installing. Missing configuration YAML files require copying the corresponding templates above. A warning about optional Xapian alone does not block installation.

After success, lock the generated files before opening access.

```bash
sudo chown root:www-data .env config/jwt config/jwt/private.pem config/jwt/public.pem
sudo chmod 0640 .env config/jwt/private.pem config/jwt/public.pem
sudo chmod 0750 config/jwt
sudo -u www-data php bin/console doctrine:schema:validate --env=prod --no-debug
sudo -u www-data php bin/console doctrine:migrations:status --env=prod --no-debug
```

Verify the baseline, forward migration status, administrator login, dashboard, news, Persian layout, file storage and mail delivery. Review sample courses, accounts and registration settings. Deny HTTP access to /main/install/ after setup. Back up the database, environment, keys and uploads together and rehearse restoring them on an isolated host. If setup fails, isolate the site and review Apache and PostgreSQL logs. Restore a verified snapshot or provision another fresh staging database. Never clear a database to bypass the installer checks.

### Diagnosing step 2

The installer evaluates access as the Apache worker. Missing paths require provisioning. Read, write and directory traversal failures are reported separately. An existing .env.local containing database overrides needs operator review because it can override wizard settings. Keep the public development endpoint read-only for environment files. Use the private setup procedure above for first installation. Xapian is optional.

InstallerLocaleResolver and InstallerEnvironment run before the application kernel boots. The functions in public/main/install/install.lib.php preserve existing caller signatures. Test changes with InstallerBehaviorTest, including weighted language fallback, literal placeholder values and preservation of unrelated local settings.
