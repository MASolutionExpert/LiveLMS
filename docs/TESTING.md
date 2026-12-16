# Testing

## CI regression suite

The GitHub Actions backend workflow runs the PostgreSQL-native regression suite:

```bash
vendor/bin/phpunit -c phpunit.ci.xml.dist --no-coverage
```

It covers the current database/Doctrine baseline, installer safety, authorization, course and forum operations, gradebook, extra fields, update handling, themes, personal-data export, and selected Moodle import/export compatibility boundaries. The test database must be freshly migrated and loaded with fixtures before running this suite.

## Full inherited suite

The unfiltered inherited suite remains available with `vendor/bin/phpunit --no-coverage`. It currently contains thousands of legacy cases outside the CI regression gate. Those cases are being ported to the PostgreSQL-native schema and current Symfony/Doctrine APIs incrementally; expand the CI suite as each area is characterized and passes independently.
