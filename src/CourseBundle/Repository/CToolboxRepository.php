<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CourseBundle\Repository;

use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CourseBundle\Entity\CGroup;
use LiveLMS\CourseBundle\Entity\CToolbox;

/**
 * @extends ResourceRepository<CToolbox>
 */
final class CToolboxRepository extends ResourceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CToolbox::class);
    }

    /**
     * @return CToolbox[]
     */
    public function findAllInContext(Course $course, ?Session $session = null, ?CGroup $group = null): array
    {
        return $this->getResourcesByCourse($course, $session, $group, null, false, true)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findOneInContext(
        int $id,
        Course $course,
        ?Session $session = null,
        ?CGroup $group = null,
    ): ?CToolbox {
        if ($id <= 0) {
            return null;
        }

        $queryBuilder = $this->getResourcesByCourse($course, $session, $group, null, false);
        $queryBuilder
            ->andWhere('resource.iid = :toolboxId')
            ->setParameter('toolboxId', $id)
            ->setMaxResults(1)
        ;

        $result = $queryBuilder->getQuery()->getOneOrNullResult();

        return $result instanceof CToolbox ? $result : null;
    }
}
