<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Repository\Node;

use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\PortfolioComment;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Repository\ResourceRepository;

/**
 * @extends ResourceRepository<PortfolioComment>
 */
class PortfolioCommentRepository extends ResourceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PortfolioComment::class);
    }

    /**
     * @return array<int, PortfolioComment>
     */
    public function findTemplatesByUser(User $user): array
    {
        $qb = $this->getResourcesByCreator($user);

        $qb->andWhere(
            $qb->expr()->eq('resource.isTemplate', true)
        );

        return $qb->getQuery()->getResult();
    }

    public function findCommentsByUser(User $user, ?Course $course, ?Session $session, ?array $orderBy = null): array
    {
        $qbComments = $this->createQueryBuilder('comment');
        $qbComments
            ->innerJoin('comment.resourceNode', 'node')
            ->where('node.creator = :owner')
            ->setParameter('owner', (int) $user->getId())
        ;

        if ($course) {
            $qbComments
                ->join('comment.item', 'item')
                ->andWhere('item.course = :course')
                ->setParameter('course', (int) $course->getId())
            ;

            if ($session) {
                $qbComments
                    ->andWhere('item.session = :session')
                    ->setParameter('session', (int) $session->getId())
                ;
            } else {
                $qbComments->andWhere('item.session IS NULL');
            }
        }

        if ($orderBy) {
            foreach ($orderBy as $sort => $order) {
                $qbComments->addOrderBy($sort, $order);
            }
        }

        return $qbComments->getQuery()->getResult();
    }
}
