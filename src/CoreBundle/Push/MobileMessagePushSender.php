<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Push;

use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\Message;
use LiveLMS\CoreBundle\Entity\MessageRelUser;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Repository\MobilePushInstallationRepository;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class MobileMessagePushSender
{
    /**
     * @param iterable<MobilePushProviderInterface> $providers
     */
    public function __construct(
        private MobilePushInstallationRepository $installationRepository,
        #[AutowireIterator('livelms.mobile_push_provider')]
        private iterable $providers,
    ) {}

    public function send(Message $message, AccessUrl $accessUrl): void
    {
        if (Message::MESSAGE_TYPE_INBOX !== $message->getMsgType() || null === $message->getId()) {
            return;
        }

        $recipients = [];

        foreach ($message->getReceivers() as $relation) {
            if (
                MessageRelUser::TYPE_SENDER === $relation->getReceiverType()
                || $relation->isDeleted()
            ) {
                continue;
            }

            $receiver = $relation->getReceiver();

            if (
                !$receiver instanceof User
                || $receiver->getId() === $message->getSender()?->getId()
                || null === $receiver->getId()
            ) {
                continue;
            }

            $recipients[(int) $receiver->getId()] = $receiver;
        }

        if ([] === $recipients) {
            return;
        }

        $notification = MobilePushNotification::fromMessage($message);
        if (null === $notification) {
            return;
        }

        $installations = $this->installationRepository->findForRecipientsAndAccessUrl(
            array_values($recipients),
            $accessUrl
        );

        foreach ($installations as $installation) {
            foreach ($this->providers as $provider) {
                if (!$provider->isConfigured() || !$provider->supports($installation->getPlatform())) {
                    continue;
                }

                $delivery = $provider->send($installation, $notification);

                if ($delivery->invalidToken) {
                    $this->installationRepository->removeInvalidInstallation($installation);
                }

                break;
            }
        }
    }
}
