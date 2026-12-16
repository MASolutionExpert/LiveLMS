# Backend tests

LiveLMS integration tests use an isolated PostgreSQL database. They must never connect to the primary application database.

## Environment

The test environment reads `.env.test`. `PostgreSqlTestConnectionTrait` derives the database name by appending `_test` to `DATABASE_NAME` and may append a worker-specific `TEST_TOKEN`.

The local test database should be owned by the restricted application test role. Do not use the PostgreSQL superuser for application tests.

Example configuration:

```dotenv
DATABASE_HOST='/var/run/postgresql'
DATABASE_PORT='5432'
DATABASE_NAME='livelms_test'
DATABASE_USER='livelms_app'
DATABASE_PASSWORD=''
DATABASE_SERVER_VERSION='18'
APP_ENV='test'
```

Run the suite with:

```bash
vendor/bin/phpunit
```

Tests that modify schema or fixtures must use a disposable test database. Recreate it only after confirming that the selected database is not used by an active development or production installation.
