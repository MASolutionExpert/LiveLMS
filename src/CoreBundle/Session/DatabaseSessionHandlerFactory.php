<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Session;

use Symfony\Component\HttpFoundation\Session\Storage\Handler\PdoSessionHandler;

/**
 * Creates Chamilo's PDO-backed session handler using the project's PostgreSQL connection settings.
 * PostgreSQL is the only supported database platform in this installation.
 */
final class DatabaseSessionHandlerFactory
{
    public const TABLE = 'php_session';

    public static function create(
        string $host,
        string $port,
        string $name,
        string $user,
        string $password,
        string $nameSuffix = '',
    ): PdoSessionHandler {
        $dsn = 'pgsql:host='.$host.';port='.$port.';dbname='.$name.$nameSuffix;

        return new PdoSessionHandler($dsn, [
            'db_table' => self::TABLE,
            'db_username' => $user,
            'db_password' => $password,
        ]);
    }
}
