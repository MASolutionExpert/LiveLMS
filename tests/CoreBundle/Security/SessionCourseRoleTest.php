<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Security;

use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Security\SessionCourseRole;
use PHPUnit\Framework\TestCase;

final class SessionCourseRoleTest extends TestCase
{
    public function testSessionMembershipRequiresTheExactCourse(): void
    {
        $course = new Course();
        $user = new User();
        $session = $this->createMock(Session::class);
        $session->expects(self::once())->method('hasCourse')->with($course)->willReturn(false);
        $session->expects(self::never())->method('hasUserAsGeneralCoach');
        $session->expects(self::never())->method('hasCourseCoachInCourse');
        $session->expects(self::never())->method('hasUserInCourse');
        self::assertNull(SessionCourseRole::resolve($user, $course, $session));
    }

    public function testMembershipDoesNotFollowPlatformRoles(): void
    {
        $course = new Course();
        $teacher = (new User())->addRole('ROLE_TEACHER');
        $learner = (new User())->addRole('ROLE_STUDENT');
        $session = new Session();
        $session->addCourse($course);
        self::assertNull(SessionCourseRole::resolve($teacher, $course, $session));
        self::assertNull(SessionCourseRole::resolve($learner, $course, $session));
        $session->addUserInCourse(Session::STUDENT, $learner, $course);
        $session->addUserInCourse(Session::COURSE_COACH, $teacher, $course);
        self::assertSame(SessionCourseRole::Learner, SessionCourseRole::resolve($learner, $course, $session));
        self::assertSame(SessionCourseRole::Instructor, SessionCourseRole::resolve($teacher, $course, $session));
    }
}
