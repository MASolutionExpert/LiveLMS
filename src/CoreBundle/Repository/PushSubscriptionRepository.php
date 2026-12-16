<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\PushSubscription;
use LiveLMS\CoreBundle\Entity\User;

/**
 * @extends ServiceEntityRepository<PushSubscription>
 */
class PushSubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PushSubscription::class);
    }

    /**
     * Find all subscriptions for a specific user.
     *
     * @return PushSubscription[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.user = :user')
            ->setParameter('user', (int) $user->getId())
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * Find a subscription by its endpoint.
     */
    public function findOneByEndpoint(string $endpoint): ?PushSubscription
    {
        return $this->createQueryBuilder('p')
            ->where('p.endpoint = :endpoint')
            ->setParameter('endpoint', $endpoint)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /**
     * Remove all subscriptions for a user (e.g. on logout).
     */
    public function removeAllByUser(User $user): void
    {
        $qb = $this->createQueryBuilder('p');
        $qb->delete()
            ->where('p.user = :user')
            ->setParameter('user', (int) $user->getId())
            ->getQuery()
            ->execute()
        ;
    }

    /**
     * Remove a subscription by endpoint.
     */
    public function removeByEndpoint(string $endpoint): void
    {
        $qb = $this->createQueryBuilder('p');
        $qb->delete()
            ->where('p.endpoint = :endpoint')
            ->setParameter('endpoint', $endpoint)
            ->getQuery()
            ->execute()
        ;
    }
}
