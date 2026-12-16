<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Repository\Node;

use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\SocialPostAttachment;
use LiveLMS\CoreBundle\Repository\ResourceRepository;

/**
 * @extends ResourceRepository<SocialPostAttachment>
 */
class SocialPostAttachmentRepository extends ResourceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SocialPostAttachment::class);
    }
}
