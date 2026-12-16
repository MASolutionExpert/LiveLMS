<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Helpers;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/** PostgreSQL pessimistic row-lock clause for raw SELECT statements. */
#[Exclude]
final class RowLock
{
    /**
     * The clause to append to a SELECT statement, with its leading space.
     *
     * @param string $of the alias (or table) to lock when the SELECT has an outer join; a plain identifier
     */
    public static function forUpdate(Connection $connection, string $of = ''): string
    {
        if (!$connection->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            throw new LogicException('Chamilo row locking requires PostgreSQL.');
        }

        if ('' !== $of && 1 === preg_match('/\\A[a-zA-Z_][a-zA-Z0-9_]*\\z/', $of)) {
            return ' FOR UPDATE OF '.$of;
        }

        return ' FOR UPDATE';
    }
}
