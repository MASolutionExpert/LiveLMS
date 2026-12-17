<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Security;

use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Entity\User;

/** Membership in this exact session/course pair. Visibility and prerequisites are separate. */
enum SessionCourseRole
{
    case Instructor;
    case Learner;

    public static function resolve(User $user, Course $course, Session $session): ?self
    {
        if (!$session->hasCourse($course)) {
            return null;
        }

        return match (true) {
            $session->hasUserAsGeneralCoach($user), $session->hasCourseCoachInCourse($user, $course) => self::Instructor,
            $session->hasUserInCourse($user, $course, Session::STUDENT) => self::Learner,
            default => null,
        };
    }
}
