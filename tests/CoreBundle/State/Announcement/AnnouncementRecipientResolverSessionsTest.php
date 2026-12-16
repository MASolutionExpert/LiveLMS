<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\State\Announcement;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\SessionRelCourse;
use LiveLMS\CoreBundle\Repository\Node\UsergroupRepository;
use LiveLMS\CoreBundle\State\Announcement\AnnouncementRecipientResolver;
use LiveLMS\CourseBundle\Repository\CGroupRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class AnnouncementRecipientResolverSessionsTest extends TestCase
{
    #[DataProvider('sessionCountProvider')]
    public function testSessionOptionRequiresAnActualCourseSession(int $count, bool $expected): void
    {
        $course = $this->createStub(Course::class);
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(self::once())
            ->method('count')
            ->with(['course' => $course])
            ->willReturn($count)
        ;

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('getRepository')
            ->with(SessionRelCourse::class)
            ->willReturn($repository)
        ;

        // Only the session lookup is exercised; group repositories are not accessed.
        $groupRepository = (new ReflectionClass(CGroupRepository::class))->newInstanceWithoutConstructor();
        $usergroupRepository = (new ReflectionClass(UsergroupRepository::class))->newInstanceWithoutConstructor();

        $resolver = new AnnouncementRecipientResolver($entityManager, $groupRepository, $usergroupRepository);

        self::assertSame($expected, $resolver->hasCourseSessions($course));
    }

    public static function sessionCountProvider(): array
    {
        return [
            'course without sessions' => [0, false],
            'course with one session' => [1, true],
            'course with multiple sessions' => [3, true],
        ];
    }
}
