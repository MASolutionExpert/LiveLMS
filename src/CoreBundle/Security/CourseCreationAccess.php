<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Security;

use LiveLMS\CoreBundle\Settings\SettingsManager;

/** Platform eligibility only. Approval, ownership and quotas remain write-time checks. */
enum CourseCreationAccess
{
    case Administrator;
    case Teacher;
    case Delegated;
    case Denied;

    public function enabled(SettingsManager $settings): bool
    {
        return match ($this) {
            self::Administrator => true,
            self::Denied => false,
            self::Teacher, self::Delegated => 'true' === $settings->getSetting('workflows.allow_users_to_create_courses', true),
        };
    }
}
