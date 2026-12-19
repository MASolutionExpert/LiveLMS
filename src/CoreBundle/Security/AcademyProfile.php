<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Security;

use LiveLMS\CoreBundle\Entity\User;

enum AcademyProfile: string
{
    case Operator = 'ROLE_LMS_OPERATOR';
    case Instructor = 'ROLE_LMS_INSTRUCTOR';
    case Learner = 'ROLE_LMS_LEARNER';

    public static function forUser(User $user): ?self
    {
        $roles = $user->assignedPlatformRoles();
        foreach (self::cases() as $profile) {
            if (\in_array($profile->value, $roles, true)) {
                return $profile;
            }
        }

        return null;
    }
}
