<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\DataProvider\Extension;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\QueryBuilder;
use LiveLMS\CourseBundle\Entity\CAttendance;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Leaves the hidden attendances out of the list for users who cannot edit them.
 *
 * Teachers and admins still receive them in the student view, so they can preview the list.
 */
final class CAttendanceExtension implements QueryCollectionExtensionInterface
{
    use CourseLinkExtensionTrait;

    public function __construct(
        private readonly Security $security,
    ) {}

    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = []
    ): void {
        if (CAttendance::class !== $resourceClass) {
            return;
        }

        $this->addCourseLinkWithVisibilityConditions($queryBuilder, true);
    }
}
