<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CourseBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Traits\NonResourceRepository;
use LiveLMS\CourseBundle\Entity\CForumThread;
use LiveLMS\CourseBundle\Entity\CForumThreadFeedback;

/**
 * @extends ServiceEntityRepository<CForumThreadFeedback>
 */
class CForumThreadFeedbackRepository extends ServiceEntityRepository
{
    use NonResourceRepository;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CForumThreadFeedback::class);
    }

    public function findOneByLegacyCommentId(int $legacyCommentId): ?CForumThreadFeedback
    {
        return $this->findOneBy(['legacyCommentId' => $legacyCommentId]);
    }

    /**
     * @return CForumThreadFeedback[]
     */
    public function findByThread(CForumThread $thread): array
    {
        return $this->findBy(['thread' => $thread], ['iid' => 'ASC']);
    }
}
