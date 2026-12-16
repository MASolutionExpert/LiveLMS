<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CourseBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Traits\NonResourceRepository;
use LiveLMS\CourseBundle\Entity\CThematicPlan;

/**
 * @extends ServiceEntityRepository<CThematicPlan>
 */
final class CThematicPlanRepository extends ServiceEntityRepository
{
    use NonResourceRepository;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CThematicPlan::class);
    }
}
