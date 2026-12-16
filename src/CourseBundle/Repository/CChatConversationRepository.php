<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CourseBundle\Repository;

use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CourseBundle\Entity\CChatConversation;

/**
 * @extends ResourceRepository<CChatConversation>
 */
final class CChatConversationRepository extends ResourceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CChatConversation::class);
    }
}
