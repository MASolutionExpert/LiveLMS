<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace Chamilo\Tests\CoreBundle;

use Chamilo\CoreBundle\Controller\Admin\RoomController;
use Chamilo\CoreBundle\Repository\Node\CourseRepository;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Pins PostgreSQL-native query shapes: joins require explicit conditions, DISTINCT sort expressions must be selected,
 * and every selected non-aggregate column must appear in GROUP BY.
 */
final class PostgreSqlPortabilityPinsTest extends TestCase
{
    public function testCourseTemplateSearchJoinsWithAnExplicitCondition(): void
    {
        $source = $this->source(CourseRepository::class);

        self::assertStringContainsString("->innerJoin('c.users', 'courseRelUser')", $source);
        self::assertStringNotContainsString("->innerJoin(CourseRelUser::class, 'courseRelUser')", $source, 'A join on the entity needs its condition.');
        self::assertStringNotContainsString("'WITH', '1 = 1'", $source, 'A cross join returned the subscriptions to the courses of other URLs.');
    }

    public function testRoomCountsGroupByTheSelectedBranch(): void
    {
        $source = $this->source(RoomController::class);

        self::assertStringContainsString("->groupBy('r.id')\n            ->addGroupBy('b.id')", $source);
    }

    public function testWhoIsOnlineSelectsItsSortColumnWhenDistinct(): void
    {
        $source = (string) file_get_contents(__DIR__.'/../../public/main/inc/lib/online.inc.php');

        self::assertStringContainsString("\$qb->getDQLPart('distinct')", $source);
        self::assertStringContainsString("\$columns[\$column].' AS HIDDEN sort_value'", $source);
    }

    private function source(string $class): string
    {
        return (string) file_get_contents((new ReflectionClass($class))->getFileName());
    }
}
