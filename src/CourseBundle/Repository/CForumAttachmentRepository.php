<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CourseBundle\Repository;

use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\ResourceNode;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CourseBundle\Entity\CForumAttachment;
use LiveLMS\CourseBundle\Entity\CGroup;

/**
 * @extends ResourceRepository<CForumAttachment>
 */
class CForumAttachmentRepository extends ResourceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CForumAttachment::class);
    }

    /*public function getResources(User $user, ResourceNode $parentNode, Course $course = null, Session $session = null, CGroup $group = null): QueryBuilder
    {
        return $this->getResourcesByCourse($course, $session, $group, $parentNode);
    }*/
}
