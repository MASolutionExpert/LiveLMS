<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\State\Mobile;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\ApiResource\Mobile\MobileMessage;
use LiveLMS\CoreBundle\Entity\Message;
use LiveLMS\CoreBundle\Helpers\UserHelper;
use LiveLMS\CoreBundle\Repository\MessageRepository;
use LogicException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<mixed, void>
 */
final readonly class MobileMessageDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private MessageRepository $messageRepository,
        private EntityManagerInterface $entityManager,
        private UserHelper $userHelper,
    ) {}

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = []
    ): void {
        if (!$operation instanceof Delete) {
            throw new LogicException('Unsupported mobile message delete operation.');
        }

        $user = $this->userHelper->getCurrent();

        if (null === $user) {
            throw new AccessDeniedHttpException('An authenticated user is required.');
        }

        $message = $this->messageRepository->findMobileMessageForUser(
            (int) ($uriVariables['id'] ?? 0),
            $user
        );

        if (!$message instanceof Message) {
            throw new NotFoundHttpException('Message not found.');
        }

        $relation = MobileMessage::findUserRelation($message, $user);

        if (null === $relation) {
            throw new NotFoundHttpException('Message not found.');
        }

        $relation->setDeletedAt(new DateTime());
        $this->entityManager->flush();
    }
}
