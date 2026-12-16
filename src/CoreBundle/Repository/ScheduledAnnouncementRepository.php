<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\ScheduledAnnouncement;

/**
 * @extends ServiceEntityRepository<ScheduledAnnouncement>
 */
class ScheduledAnnouncementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScheduledAnnouncement::class);
    }

    /**
     * Mark an announcement as sent.
     */
    public function markAsSent(ScheduledAnnouncement $announcement): void
    {
        $announcement->setSent(true);
        $this->getEntityManager()->persist($announcement);
        $this->getEntityManager()->flush();
    }
}
