<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\Message;
use LiveLMS\CoreBundle\Message\MobileMessagePushRequested;
use LiveLMS\CoreBundle\Push\MobileMessagePushSender;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class MobileMessagePushRequestedHandler
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MobileMessagePushSender $pushSender,
    ) {}

    public function __invoke(MobileMessagePushRequested $request): void
    {
        $message = $this->entityManager->find(Message::class, $request->messageId);
        $accessUrl = $this->entityManager->find(AccessUrl::class, $request->accessUrlId);

        if (!$message instanceof Message || !$accessUrl instanceof AccessUrl) {
            return;
        }

        $this->pushSender->send($message, $accessUrl);
    }
}
