<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Repository;

use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\ResourceLink;
use LiveLMS\CoreBundle\Entity\TrackEDownloads;
use LiveLMS\CoreBundle\Entity\User;

/**
 * @extends ServiceEntityRepository<TrackEDownloads>
 */
class TrackEDownloadsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TrackEDownloads::class);
    }

    /**
     * Save record of a resource being downloaded in track_e_downloads.
     */
    public function saveDownload(User $user, ?ResourceLink $resourceLink, string $documentUrl): int
    {
        $download = (new TrackEDownloads())
            ->setDownDocPath($documentUrl)
            ->setDownUserId($user->getId())
            ->setDownDate(new DateTime())
            ->setResourceLink($resourceLink)
        ;

        $this->getEntityManager()->persist($download);
        $this->getEntityManager()->flush();

        return $download->getDownId();
    }
}
