<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Helpers;

use Chamilo\CoreBundle\Database\PostgreSqlAdvisoryLock;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/** PostgreSQL session-scoped advisory locks. */
#[Exclude]
final class NamedLock
{
    public static function acquire(Connection $connection, string $name, int $timeoutSeconds = 0): bool
    {
        return (new PostgreSqlAdvisoryLock($connection))->acquire($name, $timeoutSeconds);
    }

    public static function release(Connection $connection, string $name): void
    {
        $connection->fetchOne('SELECT pg_advisory_unlock(hashtextextended(?, 0))', [$name]);
    }
}
