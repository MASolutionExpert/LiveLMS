<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\Tests\CoreBundle\Database;

use ArrayObject;
use Chamilo\CoreBundle\Database\PostgreSqlAdvisoryLock;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class PostgreSqlAdvisoryLockTest extends TestCase
{
    public function testAcquireAndReleaseUsePostgreSqlSessionLocks(): void
    {
        $calls = new ArrayObject();
        $connection = $this->createStub(Connection::class);
        $results = ['t', 't'];
        $connection->method('fetchOne')->willReturnCallback(static function (string $sql, array $params = []) use ($calls, &$results) {
            $calls[] = [$sql, $params];

            return array_shift($results);
        });
        $lock = new PostgreSqlAdvisoryLock($connection);

        self::assertTrue($lock->acquire('chamilo:test:one'));
        self::assertTrue($lock->acquire('chamilo:test:one'));
        $lock->releaseAll();

        self::assertSame([
            ['SELECT pg_try_advisory_lock(hashtextextended(?, 0))', ['chamilo:test:one']],
            ['SELECT pg_advisory_unlock(hashtextextended(?, 0))', ['chamilo:test:one']],
        ], $calls->getArrayCopy());
    }

    public function testAcquireManySortsKeysAndReleasesAlreadyAcquiredLocksOnConflict(): void
    {
        $calls = new ArrayObject();
        $connection = $this->createStub(Connection::class);
        $results = ['t', 'f', 't'];
        $connection->method('fetchOne')->willReturnCallback(static function (string $sql, array $params = []) use ($calls, &$results) {
            $calls[] = [$sql, $params];

            return array_shift($results);
        });
        $lock = new PostgreSqlAdvisoryLock($connection);

        self::assertFalse($lock->acquireMany(['z-key', 'a-key']));

        self::assertSame([
            ['SELECT pg_try_advisory_lock(hashtextextended(?, 0))', ['a-key']],
            ['SELECT pg_try_advisory_lock(hashtextextended(?, 0))', ['z-key']],
            ['SELECT pg_advisory_unlock(hashtextextended(?, 0))', ['a-key']],
        ], $calls->getArrayCopy());
    }

    public function testTimeoutRetriesUntilTheLockIsAvailable(): void
    {
        $calls = new ArrayObject();
        $connection = $this->createStub(Connection::class);
        $results = [false, 't'];
        $connection->method('fetchOne')->willReturnCallback(static function (string $sql, array $params = []) use ($calls, &$results) {
            $calls[] = [$sql, $params];

            return array_shift($results);
        });
        $lock = new PostgreSqlAdvisoryLock($connection);

        self::assertTrue($lock->acquire('wait-key', 1));
        self::assertCount(2, $calls);
        $lock->releaseAll();
    }
}
