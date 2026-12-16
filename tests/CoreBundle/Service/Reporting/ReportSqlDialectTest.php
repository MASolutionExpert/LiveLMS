<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Service\Reporting;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use InvalidArgumentException;
use LiveLMS\CoreBundle\Service\Reporting\ReportSqlDialect;
use LiveLMS\CoreBundle\Service\Reporting\SessionTimeLimit;
use PHPUnit\Framework\TestCase;

final class ReportSqlDialectTest extends TestCase
{
    private function dialect(): ReportSqlDialect
    {
        return new ReportSqlDialect(new PostgreSQLPlatform());
    }

    public function testPostgreSqlDateAndDurationExpressions(): void
    {
        $dialect = $this->dialect();
        self::assertSame("TO_CHAR(login_date, 'YYYY-MM')", $dialect->dateFormat('login_date', '%Y-%m'));
        self::assertSame("TO_CHAR(login_date, 'YYYY-MM-DD')", $dialect->dateFormat('login_date', '%Y-%m-%d'));
        self::assertSame("TO_CHAR(login_date, 'HH24')", $dialect->dateFormat('login_date', '%H'));
        self::assertSame('CAST(EXTRACT(DOW FROM login_date) AS TEXT)', $dialect->dateFormat('login_date', '%w'));
        self::assertSame(
            'CAST(TRUNC(EXTRACT(EPOCH FROM (logout_date - login_date))) AS BIGINT)',
            $dialect->secondsBetween('login_date', 'logout_date')
        );
        self::assertSame('LEAST(GREATEST(x, 0), 60)', $dialect->clamp('x', 0, 60));
    }

    public function testPostgreSqlAggregationAndConversionExpressions(): void
    {
        $dialect = $this->dialect();
        self::assertSame(
            'CASE WHEN a.x IS NULL OR b.z IS NULL THEN NULL ELSE GREATEST(a.x, b.z) END',
            $dialect->greatest('a.x', 'b.z')
        );
        self::assertSame("CONCAT_WS(' ', a, b)", $dialect->concatWords('a', 'b'));
        self::assertSame('CAST(TO_TIMESTAMP(t) AS TIMESTAMP)', $dialect->fromUnixTime('t'));
        self::assertSame(
            "STRING_AGG(DISTINCT CAST(x AS TEXT), ', ' ORDER BY CAST(x AS TEXT))",
            $dialect->groupConcatDistinct('x')
        );
    }

    public function testSessionTimeLimitUsesTheSamePostgreSqlExpression(): void
    {
        self::assertSame(
            SessionTimeLimit::sqlForSeconds('login_date', 'logout_date', 360),
            SessionTimeLimit::sqlForSecondsWithDialect($this->dialect(), 'login_date', 'logout_date', 360)
        );
        self::assertSame(
            SessionTimeLimit::sqlForSeconds('login_date', 'COALESCE(logout_date, login_date)', 0),
            SessionTimeLimit::sqlForSecondsWithDialect($this->dialect(), 'login_date', 'COALESCE(logout_date, login_date)', -5)
        );
    }

    public function testSqlExpressionsRejectUntrustedIdentifiersAndFormats(): void
    {
        $dialect = $this->dialect();

        try {
            $dialect->secondsBetween('a', 'b); DROP TABLE user; --');
            self::fail('Unexpected SQL identifier was accepted.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        try {
            $dialect->dateFormat('a', "%Y'); DROP");
            self::fail('Unexpected date format was accepted.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        $dialect->dateFormat('a', '%Y %w');
    }
}
