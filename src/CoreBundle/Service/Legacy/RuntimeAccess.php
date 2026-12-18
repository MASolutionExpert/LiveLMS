<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Legacy;

use LiveLMS\CoreBundle\Entity\User;
use LiveLMSSession;
use Symfony\Bundle\SecurityBundle\Security;

final class RuntimeAccess
{
    // Match the inherited identity check without broadening it to session coaches.
    public static function platformAdmin(Security $security): bool
    {
        $user = self::authenticated($security);

        return null !== $user && ($user->isAdmin() || $user->isSuperAdmin());
    }

    public static function sessionManager(Security $security): bool
    {
        return self::authenticated($security)?->hasRole('ROLE_SESSION_MANAGER') ?? false;
    }

    public static function portalId(): int
    {
        return api_get_current_access_url_id();
    }

    public static function extraFieldsEnabled(): bool
    {
        return (bool) api_get_configuration_value('extra');
    }

    public static function learnerId(): int
    {
        return (int) (LiveLMSSession::read('_user')['id'] ?? 0);
    }

    public static function sessionId(): int
    {
        return (int) LiveLMSSession::read('sid', 0);
    }

    private static function authenticated(Security $security): ?User
    {
        if (!$security->isGranted('IS_AUTHENTICATED_REMEMBERED')) {
            return null;
        }
        $user = $security->getUser();

        return $user instanceof User ? $user : null;
    }
}
