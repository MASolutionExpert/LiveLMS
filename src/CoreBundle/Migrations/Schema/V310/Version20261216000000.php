<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Migrations\Schema\V310;

use Doctrine\DBAL\Schema\Schema;
use LiveLMS\CoreBundle\Migrations\AbstractMigrationLiveLMS;
use RuntimeException;

/**
 * PostgreSQL-native baseline for the LiveLMS 3.1 schema.
 *
 * A fresh installation creates the complete current schema from Doctrine metadata,
 * then installs platform defaults through the supported fixtures and installer
 * services. Historical migrations from the former MySQL-based schema are intentionally
 * not replayed against that already-current schema.
 *
 * All schema changes introduced after this baseline belong in V320 (or a later
 * PostgreSQL-only namespace) as forward-only, reviewed Doctrine migrations.
 */
final class Version20261216000000 extends AbstractMigrationLiveLMS
{
    private const array REQUIRED_TABLES = [
        'user',
        'course',
        'access_url',
        'resource_node',
        'settings',
        'permission',
        'role',
        'version',
    ];

    public function getDescription(): string
    {
        return 'PostgreSQL-only current LiveLMS schema baseline';
    }

    public function up(Schema $schema): void
    {
        foreach (self::REQUIRED_TABLES as $tableName) {
            if (!$schema->hasTable($tableName)) {
                throw new RuntimeException(\sprintf('The PostgreSQL baseline requires table "%s".', $tableName));
            }
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('The PostgreSQL current-schema baseline cannot be reverted.');
    }
}
