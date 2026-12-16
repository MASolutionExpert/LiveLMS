<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Doctrine\Type;

use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use LiveLMS\CoreBundle\Doctrine\Type\CitextType;
use LiveLMS\CoreBundle\Doctrine\Type\PostgreSqlJsonbType;
use LogicException;
use PHPUnit\Framework\TestCase;

/** Native PostgreSQL database types used by the LiveLMS schema. */
final class PostgreSqlNativeTypesTest extends TestCase
{
    public function testStructuredDataUsesNativeJsonb(): void
    {
        $type = new PostgreSqlJsonbType();
        $platform = new PostgreSQLPlatform();

        self::assertSame('JSONB', $type->getSQLDeclaration([], $platform));
        self::assertSame('{"enabled":true,"count":2}', $type->convertToDatabaseValue(['enabled' => true, 'count' => 2], $platform));
        self::assertSame(['enabled' => true, 'count' => 2], $type->convertToPHPValue('{"enabled":true,"count":2}', $platform));
    }

    public function testJsonbTypeRejectsOtherPlatforms(): void
    {
        $this->expectException(LogicException::class);
        (new PostgreSqlJsonbType())->getSQLDeclaration([], new MySQLPlatform());
    }

    public function testIdentityFieldsUseNativeCitext(): void
    {
        $type = new CitextType();
        $platform = new PostgreSQLPlatform();

        self::assertSame('CITEXT', $type->getSQLDeclaration(['length' => 255], $platform));
        self::assertSame('Admin', $type->convertToPHPValue('Admin', $platform));
        self::assertSame('Admin', $type->convertToDatabaseValue('Admin', $platform));
        self::assertNull($type->convertToPHPValue(null, $platform));
    }

    public function testCitextTypeRejectsOtherPlatforms(): void
    {
        $this->expectException(LogicException::class);
        (new CitextType())->getSQLDeclaration([], new MySQLPlatform());
    }
}
