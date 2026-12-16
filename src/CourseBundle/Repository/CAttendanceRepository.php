<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CourseBundle\Repository;

use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CourseBundle\Entity\CAttendance;

/**
 * @extends ResourceRepository<CAttendance>
 */
final class CAttendanceRepository extends ResourceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CAttendance::class);
    }

    /**
     * @return CAttendance[]
     */
    public function getAttendanceListForCourse(Course $course, ?Session $session = null): array
    {
        $queryBuilder = $this->getResourcesByCourse($course, $session, null, null, true, true);
        $queryBuilder->andWhere('resource.active = 1');

        return $queryBuilder->getQuery()->getResult();
    }
}
