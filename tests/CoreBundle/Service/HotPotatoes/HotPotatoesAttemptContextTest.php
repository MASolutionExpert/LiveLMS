<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service\HotPotatoes;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\HotPotatoesAttempt;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Service\HotPotatoes\HotPotatoesAttemptService;
use LiveLMS\CourseBundle\Entity\CGroup;
use PHPUnit\Framework\TestCase;

final class HotPotatoesAttemptContextTest extends TestCase
{
    public function testAttemptIsLimitedToItsCourseSessionAndGroup(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $service = new HotPotatoesAttemptService($em);
        $course = $this->createStub(Course::class);
        $course->method('getId')->willReturn(13);
        $session = $this->createStub(Session::class);
        $session->method('getId')->willReturn(4);
        $group = $this->createStub(CGroup::class);
        $group->method('getIid')->willReturn(6);
        $attempt = new HotPotatoesAttempt(91, 'jquiz.htm', 5, 13, 4, 6);

        self::assertTrue($service->matchesContext($attempt, $course, $session, $group));
        self::assertFalse($service->matchesContext($attempt, $course, null, $group));
        self::assertFalse($service->matchesContext($attempt, $course, $session, null));
    }
}
