<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\XApiActivityProfile;

/**
 * @extends ServiceEntityRepository<XApiActivityProfile>
 */
class XApiActivityProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, XApiActivityProfile::class);
    }
}
