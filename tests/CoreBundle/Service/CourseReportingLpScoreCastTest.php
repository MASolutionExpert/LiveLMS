<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service;

use LiveLMS\CoreBundle\Service\CourseReporting\CourseReportingSectionQueryService;
use ReflectionClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * c_lp_item_view.max_score is a VARCHAR(8): PostgreSQL refuses SUM() on it, so the learning path score expressions cast it.
 * The cast must give the very result MariaDB gave summing the string directly (empty and NULL values add nothing).
 */
final class CourseReportingLpScoreCastTest extends KernelTestCase
{
    private const ROWS = "SELECT '10' AS v UNION ALL SELECT '' UNION ALL SELECT '2.5' UNION ALL SELECT NULL";

    public function testExplicitNumericSumHandlesBlankAndNullScores(): void
    {
        self::bootKernel();
        $connection = self::getContainer()->get('doctrine')->getConnection();

        $expected = $connection->fetchOne('SELECT SUM(v) FROM (VALUES (10), (NULL), (2.5), (NULL)) AS scores(v)');
        $cast = $connection->fetchOne("SELECT SUM(CAST(NULLIF(v, '') AS DECIMAL(20, 4))) FROM (".self::ROWS.') t');

        self::assertEqualsWithDelta(12.5, (float) $expected, 0.0001);
        self::assertEqualsWithDelta((float) $expected, (float) $cast, 0.0001);
    }

    public function testTheServiceCastsTheStringColumnBeforeSummingIt(): void
    {
        $source = (string) file_get_contents(
            (new ReflectionClass(CourseReportingSectionQueryService::class))->getFileName()
        );

        self::assertStringNotContainsString('SUM(item_view.max_score)', $source);
        self::assertStringContainsString("SUM(CAST(NULLIF(item_view.max_score, \\'\\') AS DECIMAL(20, 4)))", $source);
        self::assertStringContainsString("THEN CAST(NULLIF(item_view.max_score, '') AS DECIMAL(20, 4)) END", $source);
    }

    public function testRoundedAveragesAreCastToDecimalBecausePostgreSqlHasNoRoundOnDoubles(): void
    {
        $source = (string) file_get_contents(
            (new ReflectionClass(CourseReportingSectionQueryService::class))->getFileName()
        );

        self::assertStringNotContainsString('ROUND(AVG(', $source);
        self::assertStringNotContainsString('ROUND(MAX(', $source);
        self::assertStringContainsString('ROUND(CAST(AVG(CASE WHEN max_score > 0', $source);
    }
}
