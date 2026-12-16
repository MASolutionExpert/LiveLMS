<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Repository\Node;

use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\MessageAttachment;
use LiveLMS\CoreBundle\Entity\ResourceNode;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CourseBundle\Entity\CGroup;

/**
 * @extends ResourceRepository<MessageAttachment>
 */
final class MessageAttachmentRepository extends ResourceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MessageAttachment::class);
    }

    /*public function getResources(User $user, ResourceNode $parentNode, Course $course = null, Session $session = null, CGroup $group = null): QueryBuilder
    {
        return $this->getResourcesByCreator($user, $parentNode);
    }*/
}
