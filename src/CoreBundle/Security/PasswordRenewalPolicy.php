<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Security;

use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\ExtraField;
use LiveLMS\CoreBundle\Entity\ExtraFieldValues;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use Psr\Clock\ClockInterface;

final readonly class PasswordRenewalPolicy
{
    public function __construct(
        private SettingsManager $settingsManager,
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
    ) {}

    /**
     * Keep the order of the legacy JSON login response flags.
     */
    public function reason(User $user): ?PasswordRenewal
    {
        return match (true) {
            $user->mustChangePassword() => PasswordRenewal::Temporary,
            $this->mustRenewPasswordAtFirstLogin($user) => PasswordRenewal::FirstLogin,
            $this->mustRenewPasswordOnRequest($user) => PasswordRenewal::Requested,
            $this->mustRotatePassword($user) => PasswordRenewal::Rotation,
            default => null,
        };
    }

    private function mustRenewPasswordAtFirstLogin(User $user): bool
    {
        return 'true' === $this->settingsManager->getSetting('security.force_renew_password_at_first_login', true)
            && null !== $user->getPasswordRequestedAt()
            && null === $user->getConfirmationToken();
    }

    private function mustRenewPasswordOnRequest(User $user): bool
    {
        $userId = $user->getId();
        if (null === $userId) {
            return false;
        }

        $value = $this->entityManager
            ->getRepository(ExtraFieldValues::class)
            ->getValueByVariableAndItem(
                'ask_new_password',
                $userId,
                ExtraField::USER_FIELD_TYPE,
            )
        ;

        return $value instanceof ExtraFieldValues && 1 === (int) $value->getFieldValue();
    }

    private function mustRotatePassword(User $user): bool
    {
        $days = (int) $this->settingsManager->getSetting('security.password_rotation_days', true);
        if ($days <= 0) {
            return false;
        }

        $lastUpdate = $user->getPasswordUpdatedAt() ?? $user->getCreatedAt();
        if (!$lastUpdate instanceof DateTimeInterface) {
            return false;
        }

        $diffDays = $this->clock->now()->diff($lastUpdate)->days;

        return $diffDays > $days;
    }
}
