<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Doctrine\Schema;

use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\Mapping\ClassMetadata;
use LiveLMS\CoreBundle\Doctrine\Schema\ReservedWordQuotingListener;
use LiveLMS\CoreBundle\Entity\User;
use LogicException;
use PHPUnit\Framework\TestCase;

/** PostgreSQL reserved identifiers are quoted; other database platforms are rejected. */
final class ReservedWordQuotingListenerTest extends TestCase
{
    public function testUserTableIsQuotedOnPostgreSqlOnly(): void
    {
        $postgres = new ClassMetadata(User::class);
        $postgres->setPrimaryTable(['name' => 'user']);
        ReservedWordQuotingListener::quote($postgres, new PostgreSQLPlatform());
        self::assertTrue($postgres->table['quoted'] ?? false);

        $this->expectException(LogicException::class);
        $mysql = new ClassMetadata(User::class);
        $mysql->setPrimaryTable(['name' => 'user']);
        ReservedWordQuotingListener::quote($mysql, new MySQLPlatform());
    }

    public function testOrdinaryTableIsNotQuoted(): void
    {
        $metadata = new ClassMetadata(User::class);
        $metadata->setPrimaryTable(['name' => 'course']);
        ReservedWordQuotingListener::quote($metadata, new PostgreSQLPlatform());

        self::assertArrayNotHasKey('quoted', $metadata->table);
    }
}
