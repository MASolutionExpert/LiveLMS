<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Helpers;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use LiveLMS\CoreBundle\Helpers\RowLock;
use LogicException;
use PHPUnit\Framework\TestCase;

final class RowLockTest extends TestCase
{
    private function connection(object $platform): Connection
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn($platform);

        return $connection;
    }

    public function testPostgreSqlUsesForUpdateAndCanRestrictTheLockedAlias(): void
    {
        $connection = $this->connection(new PostgreSQLPlatform());

        self::assertSame(' FOR UPDATE', RowLock::forUpdate($connection));
        self::assertSame(' FOR UPDATE OF scu', RowLock::forUpdate($connection, 'scu'));
        self::assertSame(' FOR UPDATE', RowLock::forUpdate($connection, 'scu; DROP TABLE user'));
    }

    public function testNonPostgreSqlPlatformsAreRejected(): void
    {
        $this->expectException(LogicException::class);
        RowLock::forUpdate($this->connection(new MySQLPlatform()));
    }
}
