<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Installer;

use Doctrine\DBAL\Connection;
use LiveLMS\CoreBundle\Installer\InstallerDatabase;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** PostgreSQL is the single supported database platform. */
final class InstallerDatabaseTest extends TestCase
{
    public function testTheInstallerCannotSelectAnotherDatabasePlatform(): void
    {
        foreach ([null, '', 'mysql', 'mariadb', 'sqlite', 'oracle', 'postgres', 'pgsql'] as $input) {
            self::assertSame(InstallerDatabase::POSTGRESQL, InstallerDatabase::normalizeType($input));
        }

        self::assertSame('pdo_pgsql', InstallerDatabase::doctrineDriver());
        self::assertSame('pdo_pgsql', InstallerDatabase::requiredExtension());
    }

    public function testMissingExtensionNamesThePostgreSqlPackage(): void
    {
        $checked = [];
        $message = InstallerDatabase::missingExtensionMessage(
            static function (string $extension) use (&$checked): bool {
                $checked[] = $extension;

                return false;
            },
            '8.3.7'
        );

        self::assertSame(['pdo_pgsql'], $checked);
        self::assertStringContainsString('php8.3-pgsql', (string) $message);
    }

    public function testLoadedExtensionNeedsNoPackage(): void
    {
        self::assertNull(InstallerDatabase::missingExtensionMessage(static fn (string $extension): bool => 'pdo_pgsql' === $extension));
    }

    public function testPostgreSqlVersionUsesItsNativeServerSetting(): void
    {
        self::assertSame('SHOW server_version', InstallerDatabase::versionQuery());
        self::assertSame('16', InstallerDatabase::majorVersion('16.4 (Debian 16.4-1.pgdg120+2)'));
        self::assertSame('9', InstallerDatabase::majorVersion('9.6.24'));
        self::assertSame('', InstallerDatabase::majorVersion('unknown'));
    }

    public function testCitextExtensionIsRequiredAndCreatedInTheTargetDatabase(): void
    {
        $message = InstallerDatabase::citextRequiredMessage('permission denied');
        self::assertStringContainsString('CREATE EXTENSION citext', $message);
        self::assertStringContainsString('permission denied', $message);

        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())
            ->method('executeStatement')
            ->with('CREATE EXTENSION IF NOT EXISTS citext')
            ->willThrowException(new RuntimeException('permission denied'))
        ;

        self::assertStringContainsString('permission denied', (string) InstallerDatabase::createCitextExtension($connection));
    }

    public function testCitextAvailabilityIsReadFromPostgreSqlCatalogue(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())
            ->method('fetchOne')
            ->with("SELECT 1 FROM pg_available_extensions WHERE name = 'citext'")
            ->willReturn(1)
        ;

        self::assertTrue(InstallerDatabase::isCitextAvailable($connection));
    }
}
