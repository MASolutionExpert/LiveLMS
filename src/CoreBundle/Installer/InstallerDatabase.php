<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Installer;

use Doctrine\DBAL\Connection;
use Throwable;

use const PHP_VERSION;

/** PostgreSQL-only database requirements and checks for the LiveLMS installer. */
final class InstallerDatabase
{
    public const POSTGRESQL = 'postgresql';
    public const DEFAULT_POSTGRESQL_PORT = 5432;

    public static function normalizeType(mixed $type = null): string
    {
        return self::POSTGRESQL;
    }

    public static function doctrineDriver(): string
    {
        return 'pdo_pgsql';
    }

    public static function requiredExtension(): string
    {
        return 'pdo_pgsql';
    }

    public static function packageHint(string $phpVersion = PHP_VERSION): string
    {
        $branch = implode('.', \array_slice(explode('.', $phpVersion), 0, 2));

        return 'php'.$branch.'-pgsql';
    }

    /**
     * @param (callable(string): bool)|null $extensionLoaded
     */
    public static function missingExtensionMessage(
        ?callable $extensionLoaded = null,
        string $phpVersion = PHP_VERSION
    ): ?string {
        $extensionLoaded ??= 'extension_loaded';
        if ($extensionLoaded(self::requiredExtension())) {
            return null;
        }

        return \sprintf(
            'The PHP extension pdo_pgsql is not available. On Debian or Ubuntu, install %s and restart the web server.',
            self::packageHint($phpVersion)
        );
    }

    public static function citextRequiredMessage(string $detail = ''): string
    {
        return 'The PostgreSQL citext extension is required. Install the PostgreSQL contrib package and allow the LiveLMS database owner to run CREATE EXTENSION citext.'
            .('' !== $detail ? ' Server answer: '.$detail : '');
    }

    public static function isCitextAvailable(Connection $connection): bool
    {
        return false !== $connection->fetchOne("SELECT 1 FROM pg_available_extensions WHERE name = 'citext'");
    }

    public static function createCitextExtension(Connection $connection): ?string
    {
        try {
            $connection->executeStatement('CREATE EXTENSION IF NOT EXISTS citext');
        } catch (Throwable $e) {
            return self::citextRequiredMessage($e->getMessage());
        }

        return null;
    }

    public static function majorVersion(string $version): string
    {
        return 1 === preg_match('/^\s*(\d+)/', $version, $matches) ? $matches[1] : '';
    }

    public static function versionQuery(): string
    {
        return 'SHOW server_version';
    }
}
