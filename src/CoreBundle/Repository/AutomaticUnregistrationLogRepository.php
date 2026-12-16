<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\AutomaticUnregistrationLog;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\User;

/**
 * @extends ServiceEntityRepository<AutomaticUnregistrationLog>
 */
class AutomaticUnregistrationLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AutomaticUnregistrationLog::class);
    }

    public function findOneByLegacyId(int $legacyId): ?AutomaticUnregistrationLog
    {
        return $this->findOneBy(['legacyId' => $legacyId]);
    }

    /**
     * @return AutomaticUnregistrationLog[]
     */
    public function findByUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['deletedAt' => 'DESC', 'iid' => 'DESC']);
    }

    /**
     * @return AutomaticUnregistrationLog[]
     */
    public function findByCourse(Course $course): array
    {
        return $this->findBy(['course' => $course], ['deletedAt' => 'DESC', 'iid' => 'DESC']);
    }
}
