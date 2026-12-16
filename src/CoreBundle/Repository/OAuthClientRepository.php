<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Repository;

use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\OAuthClient;

/**
 * @extends ServiceEntityRepository<OAuthClient>
 */
final class OAuthClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OAuthClient::class);
    }

    public function findActiveByClientIdAndAccessUrl(string $clientId, int $accessUrlId): ?OAuthClient
    {
        return $this->createQueryBuilder('client')
            ->andWhere('client.clientId = :clientId')
            ->andWhere('client.accessUrlId = :accessUrlId')
            ->andWhere('client.revokedAt IS NULL')
            ->setParameter('clientId', $clientId)
            ->setParameter('accessUrlId', $accessUrlId)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    public function countRecentRegistrationsByIp(string $ip, DateTime $since): int
    {
        return (int) $this->createQueryBuilder('client')
            ->select('COUNT(client.id)')
            ->andWhere('client.registrationIp = :ip')
            ->andWhere('client.createdAt > :since')
            ->setParameter('ip', $ip)
            ->setParameter('since', $since, Types::DATETIME_MUTABLE)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    public function touchLastUsed(OAuthClient $client, DateTime $now): void
    {
        $lastUsedAt = $client->getLastUsedAt();
        if (null !== $lastUsedAt && $lastUsedAt->getTimestamp() > $now->getTimestamp() - 300) {
            return;
        }

        $this->createQueryBuilder('client')
            ->update()
            ->set('client.lastUsedAt', ':now')
            ->andWhere('client.id = :id')
            ->setParameter('now', $now, Types::DATETIME_MUTABLE)
            ->setParameter('id', $client->getId())
            ->getQuery()
            ->execute()
        ;

        $client->setLastUsedAt($now);
    }

    /**
     * @return array<int, OAuthClient>
     */
    public function findStaleUnusedClients(DateTime $before): array
    {
        return $this->createQueryBuilder('client')
            ->andWhere('client.createdAt < :before')
            ->andWhere('client.lastUsedAt IS NULL')
            ->setParameter('before', $before, Types::DATETIME_MUTABLE)
            ->getQuery()
            ->getResult()
        ;
    }
}
