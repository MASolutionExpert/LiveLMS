<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Legacy;

use Database;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Type;
use LiveLMS\CoreBundle\Doctrine\Type\CitextType;
use LiveLMS\CoreBundle\Doctrine\Type\PostgreSqlJsonbType;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Framework\Container;
use ReflectionClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** The legacy installer entry points are pinned to PostgreSQL only. */
final class InstallerDatabaseSystemsTest extends KernelTestCase
{
    private ?object $previousManager = null;
    private ?object $previousConnection = null;

    protected function setUp(): void
    {
        self::bootKernel();
        Container::setContainer(self::getContainer());
        Container::setLegacyServices(self::getContainer());

        require_once api_get_path(SYS_CODE_PATH).'install/install.lib.php';

        $reflection = new ReflectionClass(Database::class);
        $this->previousManager = $reflection->getProperty('em')->getValue();
        $this->previousConnection = $reflection->getProperty('connection')->getValue();
    }

    protected function tearDown(): void
    {
        $reflection = new ReflectionClass(Database::class);
        $reflection->getProperty('em')->setValue(null, $this->previousManager);
        $reflection->getProperty('connection')->setValue(null, $this->previousConnection);
        parent::tearDown();
    }

    public function testInstallerConnectionAlwaysUsesPostgreSql(): void
    {
        connectToDatabase('/var/run/postgresql', 'livelms_app', '', null, 5432);
        $params = Database::getConnection()->getParams();

        self::assertSame('pdo_pgsql', $params['driver']);
        self::assertSame('/var/run/postgresql', $params['host']);
        self::assertSame(5432, $params['port']);
        self::assertSame('postgres', $params['dbname']);

        connectToDatabase('/var/run/postgresql', 'livelms_app', '', 'livelms', 5432);
        self::assertSame('livelms', Database::getConnection()->getParams()['dbname']);
    }

    public function testInstallerReadsThePostgreSqlMajorVersion(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())
            ->method('fetchOne')
            ->with('SHOW server_version')
            ->willReturn('14.22 (Ubuntu 14.22-0ubuntu0.22.04.1)')
        ;

        self::assertSame('14', getInstallerDatabaseServerVersion($connection));
    }
    public function testReservedUserTableIsQuotedByTheDatabaseIdentifierHelper(): void
    {
        self::assertSame('"user"', Database::get_main_table_sql(TABLE_MAIN_USER));

        $sql = Database::getConnection()->createQueryBuilder()
            ->select('u.id')
            ->from(Database::get_main_table_sql(TABLE_MAIN_USER), 'u')
            ->getSQL()
        ;

        self::assertStringContainsString('FROM "user" u', $sql);
    }

    public function testLegacyEntityManagerRegistersPostgreSqlTypes(): void
    {
        connectToDatabase('/var/run/postgresql', 'livelms_app', '', 'livelms', 5432);
        self::assertInstanceOf(CitextType::class, Type::getType('citext'));
        self::assertInstanceOf(PostgreSqlJsonbType::class, Type::getType('json'));
        self::assertInstanceOf(PostgreSqlJsonbType::class, Type::getType('json_array'));
    }

    public function testLegacyEntityManagerQuotesTheReservedUserEntityTable(): void
    {
        connectToDatabase('/var/run/postgresql', 'livelms_app', '', 'livelms', 5432);
        $metadata = Database::getManager()->getClassMetadata(User::class);

        self::assertSame('user', $metadata->getTableName());
        self::assertTrue($metadata->table['quoted'] ?? false);
    }
}
