<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\Tests\Support;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\DefaultSchemaManagerFactory;

/** Creates isolated PostgreSQL schemas for DBAL integration tests. */
trait PostgreSqlTestConnectionTrait
{
    /** @var list<array{connection: Connection, schema: string}> */
    private array $postgresTestConnections = [];

    protected function createPostgreSqlTestConnection(): Connection
    {
        $configuration = new Configuration();
        $configuration->setSchemaManagerFactory(new DefaultSchemaManagerFactory());
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_pgsql',
            'host' => $_ENV['DATABASE_HOST'] ?? '/var/run/postgresql',
            'port' => (int) ($_ENV['DATABASE_PORT'] ?? 5432),
            'dbname' => ($_ENV['DATABASE_NAME'] ?? 'chamilo').'_test'.($_ENV['TEST_TOKEN'] ?? ''),
            'user' => $_ENV['DATABASE_USER'] ?? 'chamilo_app',
            'password' => $_ENV['DATABASE_PASSWORD'] ?? '',
            'serverVersion' => $_ENV['DATABASE_SERVER_VERSION'] ?? '18',
        ], $configuration);

        $schema = 'test_'.bin2hex(random_bytes(8));
        $connection->executeStatement('CREATE SCHEMA '.$connection->quoteIdentifier($schema));
        $connection->executeStatement('SET search_path TO '.$connection->quoteIdentifier($schema));
        $this->postgresTestConnections[] = ['connection' => $connection, 'schema' => $schema];

        return $connection;
    }

    protected function tearDownPostgreSqlTestConnections(): void
    {
        foreach ($this->postgresTestConnections as $entry) {
            try {
                $entry['connection']->executeStatement('DROP SCHEMA '.$entry['connection']->quoteIdentifier($entry['schema']).' CASCADE');
            } finally {
                $entry['connection']->close();
            }
        }
        $this->postgresTestConnections = [];
    }
}
