<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\State\Notebook;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\ApiResource\Notebook\NotebookItem;
use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CoreBundle\Helpers\StudentViewHelper;
use LiveLMS\CoreBundle\Helpers\UserHelper;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use LiveLMS\CourseBundle\Repository\CNotebookRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * @implements ProcessorInterface<NotebookItem, void>
 */
final readonly class NotebookDeleteProcessor implements ProcessorInterface
{
    use NotebookAccessHelperTrait;

    public function __construct(
        private CidReqHelper $cidReqHelper,
        private EntityManagerInterface $entityManager,
        private CNotebookRepository $notebookRepository,
        private Security $security,
        private UserHelper $userHelper,
        private SettingsManager $settingsManager,
        private StudentViewHelper $studentViewHelper,
    ) {}

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        $course = $this->cidReqHelper->requireDoctrineCourseEntity();
        $session = $this->cidReqHelper->getDoctrineSessionEntity();
        $this->assertNotebookSessionBelongsToCourse($session, $course);

        if (!$this->canReadNotebook(
            $this->security,
            $this->userHelper,
            $this->settingsManager,
            $course,
            $session,
        )) {
            throw new AccessDeniedHttpException('You are not allowed to view Notebook in this context.');
        }

        $studentView = $this->studentViewHelper->isActive();
        if (!$this->canWriteNotebook(
            $this->entityManager,
            $this->security,
            $this->userHelper,
            $this->settingsManager,
            $course,
            $session,
            $studentView,
        )) {
            throw new AccessDeniedHttpException('Notebook is read-only in this context.');
        }

        $noteId = isset($uriVariables['iid']) ? (int) $uriVariables['iid'] : 0;
        $user = $this->getNotebookUser($this->userHelper);
        $note = $this->findOwnedNotebookInContext(
            $this->notebookRepository,
            $user,
            $course,
            $session,
            $noteId,
        );

        $this->notebookRepository->delete($note);
        $this->registerNotebookAction('deletenote', $course, $session, $noteId);
    }
}
