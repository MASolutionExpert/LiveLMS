<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Entity\UserActivityStatusArchive;

/**
 * @extends ServiceEntityRepository<UserActivityStatusArchive>
 */
class UserActivityStatusArchiveRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserActivityStatusArchive::class);
    }

    public function findOneByLegacyTrackingId(int $legacyTrackingId): ?UserActivityStatusArchive
    {
        return $this->findOneBy(['legacyTrackingId' => $legacyTrackingId]);
    }

    /**
     * @return UserActivityStatusArchive[]
     */
    public function findByUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['sessionTimeAt' => 'DESC', 'iid' => 'DESC']);
    }
}
