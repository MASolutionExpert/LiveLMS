<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\EventSubscriber;

use LiveLMS\CoreBundle\Event\AbstractEvent;
use LiveLMS\CoreBundle\Event\Events;
use LiveLMS\CoreBundle\Event\NotificationContentFormattedEvent;
use LiveLMS\CoreBundle\Service\Message\MessageInboundMailService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final readonly class MessageInboundMailSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private MessageInboundMailService $inboundMailService,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            Events::NOTIFICATION_CONTENT_FORMATTED => ['onNotificationContentFormatted', 1000],
        ];
    }

    public function onNotificationContentFormatted(NotificationContentFormattedEvent $event): void
    {
        if (AbstractEvent::TYPE_POST !== $event->getType()) {
            return;
        }

        $event->setContent(
            $this->inboundMailService->prependPreparedReplyMarker($event->getContent())
        );
    }
}
