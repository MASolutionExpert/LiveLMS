<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Gradebook;

use DateTime;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\GradebookCategory;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Entity\Skill;
use LiveLMS\CoreBundle\Entity\SkillRelGradebook;
use LiveLMS\CoreBundle\Entity\SkillRelUser;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Settings\SettingsManager;

final readonly class GradebookSkillAwarder
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SettingsManager $settingsManager,
    ) {}

    public function award(
        GradebookCategory $category,
        User $user,
        Course $course,
        ?Session $session,
    ): int {
        if (!$this->isSkillToolEnabled()) {
            return 0;
        }

        $affected = $this->awardCategory($category, $user, $course, $session);
        if ($affected > 0) {
            $this->entityManager->flush();
        }

        return $affected;
    }

    private function awardCategory(
        GradebookCategory $category,
        User $user,
        Course $course,
        ?Session $session,
    ): int {
        $affected = 0;

        foreach ($category->getSkills() as $relation) {
            if (!$relation instanceof SkillRelGradebook) {
                continue;
            }

            $skill = $relation->getSkill();
            if (!$skill instanceof Skill || null === $skill->getId() || !$skill->isAcquirable()) {
                continue;
            }

            $criteria = [
                'user' => $user,
                'skill' => $skill,
                'course' => $course,
                'session' => $session,
            ];
            $existing = $this->entityManager->getRepository(SkillRelUser::class)->findOneBy($criteria);
            if ($existing instanceof SkillRelUser) {
                continue;
            }

            $skillRelUser = (new SkillRelUser())
                ->setUser($user)
                ->setSkill($skill)
                ->setCourse($course)
                ->setAcquiredSkillAt(new DateTime('now', new DateTimeZone('UTC')))
                ->setValidationStatus(1)
                ->setArgumentation('')
                ->setArgumentationAuthorId((int) $user->getId())
            ;
            if ($session instanceof Session) {
                $skillRelUser->setSession($session);
            }

            $this->entityManager->persist($skillRelUser);
            $affected++;
        }

        foreach ($category->getSubCategories() as $subCategory) {
            if ($subCategory instanceof GradebookCategory) {
                $affected += $this->awardCategory($subCategory, $user, $course, $session);
            }
        }

        return $affected;
    }

    private function isSkillToolEnabled(): bool
    {
        $value = $this->settingsManager->getSetting('skill.allow_skills_tool', true);

        return true === $value || 'true' === strtolower((string) $value) || '1' === (string) $value;
    }
}
