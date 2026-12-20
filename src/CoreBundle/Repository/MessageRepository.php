<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\Message;
use LiveLMS\CoreBundle\Entity\MessageRelUser;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Traits\Repository\RepositoryQueryBuilderTrait;

/**
 * @extends ServiceEntityRepository<Message>
 */
class MessageRepository extends ServiceEntityRepository
{
    use RepositoryQueryBuilderTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    public function update(Message $message, bool $andFlush = true): void
    {
        $this->getEntityManager()->persist($message);
        if ($andFlush) {
            $this->getEntityManager()->flush();
        }
    }

    public function delete(Message $message): void
    {
        $this->getEntityManager()->remove($message);
        $this->getEntityManager()->flush();
    }

    /**
     * @return Message[]
     */
    public function getMessageByUser(User $user, int $type)
    {
        $qb = $this->addReceiverQueryBuilder($user);
        $qb = $this->addMessageTypeQueryBuilder($type, $qb);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return Message[]
     */
    public function findMobileMessagesForUser(
        User $user,
        string $box,
        ?string $search = null,
        ?bool $unread = null,
        ?bool $starred = null,
        int $limit = 50
    ): array {
        $queryBuilder = $this->createQueryBuilder('message')
            ->innerJoin('message.receivers', 'userRelation')
            ->where('userRelation.receiver = :user')
            ->andWhere('userRelation.deletedAt IS NULL OR userRelation.deletedAt > CURRENT_TIMESTAMP()')
            ->andWhere('message.msgType = :messageType')
            ->andWhere('message.status <> :deletedStatus')
            ->setParameter('user', (int) $user->getId())
            ->setParameter('senderType', MessageRelUser::TYPE_SENDER)
            ->setParameter('messageType', Message::MESSAGE_TYPE_INBOX)
            ->setParameter('deletedStatus', Message::MESSAGE_STATUS_DELETED)
            ->orderBy('message.sendDate', 'DESC')
            ->addOrderBy('message.id', 'DESC')
        ;

        if ('sent' === $box) {
            $queryBuilder
                ->andWhere('userRelation.receiverType = :senderType')
                ->andWhere('message.sender = :user')
            ;
        } else {
            $queryBuilder->andWhere('userRelation.receiverType <> :senderType');
        }

        $normalizedSearch = trim((string) $search);

        if ('' !== $normalizedSearch) {
            $queryBuilder
                ->andWhere('LOWER(message.title) LIKE LOWER(:search) OR LOWER(message.content) LIKE LOWER(:search)')
                ->setParameter('search', '%'.mb_strtolower($normalizedSearch).'%')
            ;
        }

        if (null !== $unread && 'sent' !== $box) {
            $queryBuilder
                ->andWhere('userRelation.read = :read')
                ->setParameter('read', !$unread)
            ;
        }

        if (null !== $starred) {
            $queryBuilder
                ->andWhere('userRelation.starred = :starred')
                ->setParameter('starred', $starred)
            ;
        }

        return $queryBuilder
            ->setMaxResults(max(1, min($limit, 100)))
            ->getQuery()
            ->getResult()
        ;
    }

    public function findMobileMessageForUser(int $messageId, User $user): ?Message
    {
        if ($messageId <= 0) {
            return null;
        }

        return $this->createQueryBuilder('message')
            ->innerJoin('message.receivers', 'userRelation')
            ->where('message.id = :messageId')
            ->andWhere('userRelation.receiver = :user')
            ->andWhere('userRelation.deletedAt IS NULL OR userRelation.deletedAt > CURRENT_TIMESTAMP()')
            ->andWhere('message.msgType = :messageType')
            ->andWhere('message.status <> :deletedStatus')
            ->setParameter('messageId', $messageId)
            ->setParameter('user', (int) $user->getId())
            ->setParameter('messageType', Message::MESSAGE_TYPE_INBOX)
            ->setParameter('deletedStatus', Message::MESSAGE_STATUS_DELETED)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    protected function addReceiverQueryBuilder(User $user, ?QueryBuilder $qb = null): QueryBuilder
    {
        $qb = $this->getOrCreateQueryBuilder($qb, 'm');
        $qb
            ->join('m.receivers', 'r')
            ->andWhere('r.receiver = :user')
            ->setParameter('user', (int) $user->getId())
        ;

        return $qb;
    }

    protected function addMessageTypeQueryBuilder(int $type, ?QueryBuilder $qb = null): QueryBuilder
    {
        $qb = $this->getOrCreateQueryBuilder($qb, 'm');
        $qb
            ->andWhere('m.msgType = :type')
            ->setParameter('type', $type)
        ;

        return $qb;
    }

    public function findByGroupId(int $groupId)
    {
        $qb = $this->createQueryBuilder('m');
        $qb->where('m.group = :groupId')
            ->andWhere('m.status NOT IN (:excludedStatuses)')
            ->setParameter('groupId', $groupId)
            ->setParameter('excludedStatuses', [Message::MESSAGE_STATUS_DRAFT, Message::MESSAGE_STATUS_DELETED])
            ->orderBy('m.id', 'ASC')
        ;

        return $qb->getQuery()->getResult();
    }

    public function getMessagesByGroup(int $groupId, bool $mainMessagesOnly = false): array
    {
        $qb = $this->createQueryBuilder('m');

        $qb->where('m.group = :group')
            ->andWhere('m.msgType = :msgType')
            ->setParameter('group', $groupId)
            ->setParameter('msgType', Message::MESSAGE_TYPE_GROUP)
        ;

        if ($mainMessagesOnly) {
            $qb->andWhere($qb->expr()->orX(
                $qb->expr()->isNull('m.parent'),
                $qb->expr()->eq('m.parent', ':zeroParent')
            ))
                ->setParameter('zeroParent', 0)
            ;
        }

        $qb->orderBy('m.id', 'ASC');

        return $qb->getQuery()->getResult();
    }

    public function getMessagesByGroupAndMessage(int $groupId, int $messageId): array
    {
        $qb = $this->createQueryBuilder('m')
            ->where('m.group = :groupId')
            ->andWhere('m.msgType = :msgType')
            ->setParameter('groupId', $groupId)
            ->setParameter('msgType', Message::MESSAGE_TYPE_GROUP)
            ->orderBy('m.id', 'ASC')
        ;

        $allMessages = $qb->getQuery()->getResult();

        return $this->filterMessagesStartingFromId($allMessages, $messageId);
    }

    public function deleteTopicAndChildren(int $groupId, int $topicId): void
    {
        $entityManager = $this->getEntityManager();
        $messages = $this->createQueryBuilder('m')
            ->where('m.group = :groupId AND (m.id = :topicId OR m.parent = :topicId)')
            ->setParameter('groupId', $groupId)
            ->setParameter('topicId', $topicId)
            ->getQuery()
            ->getResult()
        ;

        /** @var Message $message */
        foreach ($messages as $message) {
            $message->setMsgType(Message::MESSAGE_STATUS_DELETED);
            $entityManager->persist($message);
        }

        $entityManager->flush();
    }

    /**
     * Filters messages starting from a specific message ID.
     * This function first adds the message with the given start ID to the filtered list.
     * Then, it checks all messages to find descendants of the message with the start ID
     * and adds them to the filtered list as well.
     */
    private function filterMessagesStartingFromId(array $messages, int $startId): array
    {
        $filtered = [];

        foreach ($messages as $message) {
            if ($message->getId() == $startId) {
                $filtered[] = $message;

                break;
            }
        }

        foreach ($messages as $message) {
            if ($this->isDescendantOf($message, $startId, $messages)) {
                $filtered[] = $message;
            }
        }

        return $filtered;
    }

    /**
     * Determines if a given message is a descendant of another message identified by startId.
     * A descendant is a message that has a chain of parent messages leading up to the message
     * with the startId. This function iterates up the parent chain of the given message to
     * check if any parent matches the startId.
     */
    private function isDescendantOf(Message $message, int $startId, array $allMessages): bool
    {
        while ($parent = $message->getParent()) {
            if ($parent->getId() == $startId) {
                return true;
            }

            $filteredMessages = array_filter($allMessages, function ($m) use ($parent) {
                return $m->getId() === $parent->getId();
            });

            $message = \count($filteredMessages) ? array_values($filteredMessages)[0] : null;

            if (!$message) {
                break;
            }
        }

        return false;
    }

    public function usersHaveSharedMessages(?User $currentUser, ?User $targetUser): bool
    {
        if (null === $currentUser || null === $targetUser) {
            return false;
        }

        $qb = $this->createQueryBuilder('m');
        $qb->select('m')
            ->innerJoin('m.receivers', 'mr')
            ->where('mr.receiver = :userTwo')
            ->andWhere('m.sender = :userOne')
            ->setParameter('userOne', (int) $targetUser->getId())
            ->setParameter('userTwo', (int) $currentUser->getId())
            ->setMaxResults(1)
        ;

        return \count($qb->getQuery()->getResult()) > 0;
    }
}
