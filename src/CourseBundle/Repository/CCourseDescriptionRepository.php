<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CourseBundle\Repository;

use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\ResourceLink;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CourseBundle\Entity\CCourseDescription;
use LiveLMS\CourseBundle\Entity\CGroup;

/**
 * @extends ResourceRepository<CCourseDescription>
 */
final class CCourseDescriptionRepository extends ResourceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CCourseDescription::class);
    }

    public function findByTypeInCourse(int $type, Course $course, ?Session $session = null, ?CGroup $group = null): array
    {
        $qb = $this->getResourcesByCourse($course, $session, $group)
            ->andWhere('resource.descriptionType = :description_type')
            ->setParameter('description_type', $type)
            ->addOrderBy('resource.progress', 'ASC')
            ->addOrderBy('resource.iid', 'ASC')
        ;

        return $qb->getQuery()->getResult();
    }

    public function findAllInCourse(Course $course, ?Session $session = null, ?CGroup $group = null): array
    {
        $qb = $this->getResourcesByCourse($course, $session, $group, displayOrder: true)
            ->addOrderBy('resource.iid', 'ASC')
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * Returns the published base-course descriptions only; no role bypass.
     * Used by the public catalogue, where the descriptions are shown to any visitor:
     * a draft, pending or deleted description is never listed, whoever asks.
     */
    public function findAllInCourseForCatalogue(Course $course): array
    {
        $qb = $this->getResourcesByCourseIgnoreVisibility($course)
            ->andWhere('links.visibility = :catalogueVisibility')
            ->setParameter('catalogueVisibility', ResourceLink::VISIBILITY_PUBLISHED)
            ->orderBy('links.displayOrder', 'ASC')
            ->addOrderBy('resource.iid', 'ASC')
        ;

        return $qb->getQuery()->getResult();
    }
}
