# PostgreSQL forward migrations

Chamilo's installed schema is PostgreSQL-only. A fresh installation creates the current schema from Doctrine ORM metadata, loads the current fixtures, and records the immutable V310 baseline (`Version20261216000000`). The historical MySQL/MariaDB migration chain is not replayed.

All schema and data changes made after this baseline belong in this namespace. Generate a candidate migration with:

```bash
php bin/console doctrine:migrations:diff --namespace='Chamilo\CoreBundle\Migrations\Schema\V320' --formatted
```

Review every generated statement before applying it. Migrations must use PostgreSQL syntax and types, be safe to run on PostgreSQL 18+, preserve existing administrator data, and provide a deliberate rollback or explicitly declare themselves irreversible. Do not add a second database platform, SQL-rewriting middleware, or runtime dialect fallback.

The Doctrine mapping is the source of truth for the current schema. `doctrine:schema:validate` must pass after every migration. The `citext` extension is required by the identity-field mappings and is provisioned by the installer.
