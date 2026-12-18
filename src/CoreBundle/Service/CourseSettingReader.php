<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Settings\CourseSettingPolicyManager;
use LiveLMS\CourseBundle\Entity\CCourseSetting;
use Symfony\Contracts\Service\ResetInterface;

final class CourseSettingReader implements ResetInterface
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private array $values = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CourseSettingPolicyManager $policies,
    ) {}

    public function reset(): void
    {
        $this->values = [];
    }

    public function enabled(Course $course, string $name): bool
    {
        return \in_array(strtolower((string) $this->get($course, $name)), ['1', 'true', 'yes', 'on'], true);
    }

    public function get(Course|int $course, string $name, ?string $category = null): mixed
    {
        $id = $course instanceof Course ? (int) $course->getId() : $course;
        if ($id <= 0 || empty($name)) {
            return -1;
        }

        if (!isset($this->values[$id])) {
            $rows = $this->em->createQueryBuilder()
                ->select('s.variable AS variable', 's.value AS value')
                ->from(CCourseSetting::class, 's')
                ->where('s.cId = :courseId')
                ->setParameter('courseId', $id)
                ->getQuery()
                ->getArrayResult()
            ;
            if ([] !== $rows) {
                $this->values[$id] = array_column($rows, 'value', 'variable');
            }
        }

        $value = $this->values[$id][$name] ?? null;
        $recipients = 'email_alert_manager_on_new_quiz' === $name;
        if ($recipients && null !== $value) {
            $value = explode(',', $value);
        }

        $effective = $this->policies->effectiveValue($name, $value, -1, $category);
        if ($recipients && \is_string($effective) && '-1' !== $effective && '' !== $effective) {
            return explode(',', $effective);
        }

        return $effective;
    }
}
