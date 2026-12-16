<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\Tests\CoreBundle\Helpers;

use ArrayObject;
use Chamilo\CoreBundle\Helpers\NamedLock;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class NamedLockTest extends TestCase
{
    public function testNamedLocksUsePostgreSqlAdvisoryLocks(): void
    {
        $calls = new ArrayObject();
        $connection = $this->createStub(Connection::class);
        $results = [true, false, true];
        $connection->method('fetchOne')->willReturnCallback(static function (string $sql, array $params = []) use ($calls, &$results) {
            $calls[] = [$sql, $params];

            return array_shift($results);
        });

        self::assertTrue(NamedLock::acquire($connection, 'name'));
        self::assertFalse(NamedLock::acquire($connection, 'name'));
        NamedLock::release($connection, 'name');

        self::assertSame([
            ['SELECT pg_try_advisory_lock(hashtextextended(?, 0))', ['name']],
            ['SELECT pg_try_advisory_lock(hashtextextended(?, 0))', ['name']],
            ['SELECT pg_advisory_unlock(hashtextextended(?, 0))', ['name']],
        ], $calls->getArrayCopy());
    }

    public function testNamedLockCanWaitForAContendedLock(): void
    {
        $calls = new ArrayObject();
        $connection = $this->createStub(Connection::class);
        $results = [false, true];
        $connection->method('fetchOne')->willReturnCallback(static function (string $sql, array $params = []) use ($calls, &$results) {
            $calls[] = [$sql, $params];

            return array_shift($results);
        });

        self::assertTrue(NamedLock::acquire($connection, 'name', 1));
        self::assertCount(2, $calls);
    }
}
