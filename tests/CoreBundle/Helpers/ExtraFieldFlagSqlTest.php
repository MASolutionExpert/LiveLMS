<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Helpers;

use Doctrine\DBAL\Connection;
use LiveLMS\CoreBundle\Helpers\ExtraFieldFlagSql;
use PHPUnit\Framework\TestCase;

/** Extra-field flag values are stored as text; PostgreSQL compares them to the literal text value. */
final class ExtraFieldFlagSqlTest extends TestCase
{
    public function testTextFlagComparisonIsPostgreSqlNative(): void
    {
        $connection = $this->createStub(Connection::class);
        self::assertSame("v.field_value = '1'", ExtraFieldFlagSql::isOne($connection, 'v.field_value'));
    }
}
