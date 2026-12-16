<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\Api;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\ResourceLink;
use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CoreBundle\Service\LearningPath\LearningPathBackupEmptyException;
use LiveLMS\CoreBundle\Service\LearningPath\LearningPathBackupResourceException;
use LiveLMS\CoreBundle\Service\LearningPath\LearningPathLiveLMSBackupExportService;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use LiveLMS\CoreBundle\State\LearningPath\LearningPathStateHelperTrait;
use LiveLMS\CourseBundle\Entity\CLp;
use LiveLMS\CourseBundle\Repository\CLpRepository;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use const PHP_SESSION_ACTIVE;

#[IsGranted('ROLE_USER')]
final class LearningPathLiveLMSBackupExportAction extends AbstractController
{
    use LearningPathStateHelperTrait;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
        private readonly SettingsManager $settingsManager,
        private readonly CLpRepository $learningPathRepository,
        private readonly LearningPathLiveLMSBackupExportService $exportService,
        private readonly CidReqHelper $cidReqHelper,
    ) {}

    #[Route(
        '/api/learning_paths/{lpId}/livelms-backup.zip',
        name: 'api_learning_path_livelms_backup',
        requirements: ['lpId' => '\d+'],
        methods: ['GET'],
    )]
    public function __invoke(int $lpId, Request $request): BinaryFileResponse
    {
        if (!$this->settingEnabled('lp.allow_lp_livelms_export')) {
            throw new AccessDeniedHttpException('LiveLMS learning path export is disabled.');
        }

        $course = $this->cidReqHelper->requireDoctrineCourseEntity();
        $session = $this->cidReqHelper->getDoctrineSessionEntity();
        $group = $this->getContextGroup($this->entityManager, $this->cidReqHelper, $course);
        if (null !== $group) {
            throw new BadRequestHttpException('LiveLMS learning path export is not available in a group context.');
        }

        $this->assertLearningPathTeacher($this->security);

        $learningPath = $this->learningPathRepository->find($lpId);
        if (!$learningPath instanceof CLp) {
            throw new NotFoundHttpException('Learning path not found.');
        }

        $resourceNode = $learningPath->getResourceNode();
        if (null === $resourceNode || !$this->security->isGranted('EDIT', $resourceNode)) {
            throw new AccessDeniedHttpException('You are not allowed to export this learning path.');
        }

        $resourceLink = $this->getContextResourceLink($learningPath, $course, $session, null);
        if (!$resourceLink instanceof ResourceLink) {
            throw new AccessDeniedHttpException('The learning path is not linked to the current context.');
        }

        if (PHP_SESSION_ACTIVE === session_status()) {
            session_write_close();
        }

        try {
            $archivePath = $this->exportService->export($learningPath, $course, $session);
        } catch (LearningPathBackupEmptyException $exception) {
            throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
        } catch (LearningPathBackupResourceException $exception) {
            throw new UnprocessableEntityHttpException($exception->getMessage(), $exception);
        } catch (RuntimeException $exception) {
            throw new HttpException(500, 'The LiveLMS learning path backup could not be generated.', $exception);
        }

        $filename = \sprintf('learning-path-%d-%s.zip', $lpId, date('Ymd-His'));

        $response = new BinaryFileResponse($archivePath);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('Content-Type', 'application/zip');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $filename);
        $response->deleteFileAfterSend(true);

        return $response;
    }

    private function settingEnabled(string $name): bool
    {
        return \in_array(
            strtolower(trim((string) $this->settingsManager->getSetting($name, true))),
            ['1', 'true', 'yes', 'on'],
            true,
        );
    }
}
