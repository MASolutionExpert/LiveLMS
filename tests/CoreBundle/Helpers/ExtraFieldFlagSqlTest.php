<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\Tests\CoreBundle\Helpers;

use Chamilo\CoreBundle\Helpers\ExtraFieldFlagSql;
use Doctrine\DBAL\Connection;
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
