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
use Symfony\Component\HttpFoundation\Request;

/** The legacy installer entry points are pinned to PostgreSQL only. */
final class InstallerDatabaseSystemsTest extends KernelTestCase
{
    private ?object $previousManager = null;
    private ?object $previousConnection = null;

    public function testInstallerChoosesBestSupportedLanguage(): void
    {
        $request = new Request();
        $request->headers->set('Accept-Language', 'zh-TW');
        self::assertSame('zh_TW', detectBrowserLanguage($request));

        $request = new Request();
        $request->headers->set('Accept-Language', 'xx,fa-IR;q=0.9');
        self::assertSame('fa_IR', detectBrowserLanguage($request));
    }

    public function testMissingInstallerPathsAreReportedWithoutCreatingFiles(): void
    {
        $root = sys_get_temp_dir().'/livelms-'.bin2hex(random_bytes(8)).'/';
        $checks = array_column(installerPathChecks($root), 'status', 'item');
        foreach (['.env', 'var/cache', 'var/log', 'var/upload', 'config/jwt', 'config/plugin.yaml'] as $path) {
            self::assertFalse($checks[$root.$path]);
        }
        self::assertDirectoryDoesNotExist($root);
    }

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

    /**
     * @return array{host: string, user: string, password: string, dbname: string, port: int}
     */
    private function getConfiguredConnectionParams(): array
    {
        $connection = self::getContainer()->get('doctrine.dbal.default_connection');
        $params = $connection->getParams();

        return [
            'host' => (string) ($params['host'] ?? '127.0.0.1'),
            'user' => (string) ($params['user'] ?? ''),
            'password' => (string) ($params['password'] ?? ''),
            'dbname' => (string) ($params['dbname'] ?? ''),
            'port' => (int) ($params['port'] ?? 5432),
        ];
    }

    private function connectToConfiguredTestDatabase(): void
    {
        $params = $this->getConfiguredConnectionParams();
        connectToDatabase($params['host'], $params['user'], $params['password'], $params['dbname'], $params['port']);
    }

    public function testInstallerConnectionAlwaysUsesPostgreSql(): void
    {
        $configured = $this->getConfiguredConnectionParams();
        connectToDatabase($configured['host'], $configured['user'], $configured['password'], null, $configured['port']);
        $params = Database::getConnection()->getParams();

        self::assertSame('pdo_pgsql', $params['driver']);
        self::assertSame($configured['host'], $params['host']);
        self::assertSame($configured['port'], $params['port']);
        self::assertSame('postgres', $params['dbname']);

        $this->connectToConfiguredTestDatabase();
        self::assertSame($configured['dbname'], Database::getConnection()->getParams()['dbname']);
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
        $this->connectToConfiguredTestDatabase();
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
        $this->connectToConfiguredTestDatabase();
        self::assertInstanceOf(CitextType::class, Type::getType('citext'));
        self::assertInstanceOf(PostgreSqlJsonbType::class, Type::getType('json'));
        self::assertInstanceOf(PostgreSqlJsonbType::class, Type::getType('json_array'));
    }

    public function testLegacyEntityManagerQuotesTheReservedUserEntityTable(): void
    {
        $this->connectToConfiguredTestDatabase();
        $metadata = Database::getManager()->getClassMetadata(User::class);

        self::assertSame('user', $metadata->getTableName());
        self::assertTrue($metadata->table['quoted'] ?? false);
    }
}
