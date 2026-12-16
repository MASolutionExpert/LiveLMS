<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace Chamilo\Tests\CoreBundle\Session;

use Chamilo\CoreBundle\Session\DatabaseSessionHandlerFactory;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\PdoSessionHandler;

/** The session handler must use the same PostgreSQL endpoint and credentials as Doctrine. */
final class DatabaseSessionHandlerFactoryTest extends TestCase
{
    private static function property(PdoSessionHandler $handler, string $name): mixed
    {
        return (new ReflectionProperty(PdoSessionHandler::class, $name))->getValue($handler);
    }

    public function testUnixSocketConnectionUsesPeerAuthentication(): void
    {
        $handler = DatabaseSessionHandlerFactory::create('/var/run/postgresql', '5432', 'chamilo', 'chamilo_app', '', '_test');

        self::assertSame('pgsql:host=/var/run/postgresql;port=5432;dbname=chamilo_test', self::property($handler, 'dsn'));
        self::assertSame('chamilo_app', self::property($handler, 'username'));
        self::assertSame('', self::property($handler, 'password'));
        self::assertSame('php_session', self::property($handler, 'table'));
    }

    public function testTcpConnectionUsesPostgreSqlCredentials(): void
    {
        $handler = DatabaseSessionHandlerFactory::create('127.0.0.1', '5432', 'chamilo', 'chamilo_app', 'secret');

        self::assertSame('pgsql:host=127.0.0.1;port=5432;dbname=chamilo', self::property($handler, 'dsn'));
        self::assertSame('chamilo_app', self::property($handler, 'username'));
        self::assertSame('secret', self::property($handler, 'password'));
    }
}
