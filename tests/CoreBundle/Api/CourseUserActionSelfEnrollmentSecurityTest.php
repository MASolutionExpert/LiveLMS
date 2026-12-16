<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace Chamilo\Tests\CoreBundle\Api;

use Chamilo\CoreBundle\Entity\Course;
use Chamilo\CoreBundle\Entity\Session;
use Chamilo\CoreBundle\Entity\SessionRelCourseRelUser;
use Chamilo\CoreBundle\Entity\User;
use Chamilo\CoreBundle\Repository\SessionRepository;
use Chamilo\CoreBundle\Settings\SettingsManager;
use Chamilo\Tests\AbstractApiTest;
use Chamilo\Tests\ChamiloTestTrait;

/**
 * A session coach may manage enrolment but must not use that permission to add themselves as a learner.
 * Platform administrators retain the explicit self-enrolment bypass.
 */
final class CourseUserActionSelfEnrollmentSecurityTest extends AbstractApiTest
{
    use ChamiloTestTrait;

    public function testNonAdminSessionCoachCannotSubscribeThemselvesAsLearner(): void
    {
        self::getContainer()->get(SettingsManager::class)->updateSetting(
            'workflows.allow_user_course_subscription_by_course_admin',
            'true',
        );

        $course = $this->createCourse('Self-enrolment guard '.bin2hex(random_bytes(4)));
        $coach = $this->createUser('self_enrol_coach_'.bin2hex(random_bytes(4)));
        $learner = $this->createUser('self_enrol_learner_'.bin2hex(random_bytes(4)), '', '', 'ROLE_STUDENT');

        $session = $this->createSession('Self-enrolment session '.bin2hex(random_bytes(4)));
        $session->addGeneralCoach($coach)->addCourse($course);
        self::getContainer()->get(SessionRepository::class)->update($session);

        $response = $this->createClientWithCredentials($this->getUserTokenFromUser($coach))->request(
            'POST',
            '/api/course-users/actions/subscribe?cid='.$course->getId().'&sid='.$session->getId(),
            ['json' => ['userIds' => [(int) $coach->getId(), (int) $learner->getId()]]],
        );

        self::assertResponseIsSuccessful();
        $payload = $response->toArray();
        self::assertSame([(int) $learner->getId()], $payload['affectedIds']);
        self::assertNotContains((int) $coach->getId(), $payload['affectedIds']);

        $em = $this->getEntityManager();
        self::assertNull($em->getRepository(SessionRelCourseRelUser::class)->findOneBy([
            'session' => $session,
            'course' => $course,
            'user' => $coach,
            'status' => Session::STUDENT,
        ]));
        self::assertNotNull($em->getRepository(SessionRelCourseRelUser::class)->findOneBy([
            'session' => $session,
            'course' => $course,
            'user' => $learner,
            'status' => Session::STUDENT,
        ]));
    }
}
