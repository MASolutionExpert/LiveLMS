<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Traits;

use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Helpers\GlideHelper;
use LiveLMS\CoreBundle\Helpers\UserHelper;
use LiveLMS\CoreBundle\Repository\Node\IllustrationRepository;
use LiveLMS\CoreBundle\Repository\Node\MessageAttachmentRepository;
use LiveLMS\CoreBundle\Repository\ResourceFactory;
use LiveLMS\CoreBundle\Repository\ResourceNodeRepository;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use LiveLMS\CourseBundle\Repository\CAnnouncementAttachmentRepository;
use LiveLMS\CourseBundle\Repository\CAnnouncementRepository;
use LiveLMS\CourseBundle\Repository\CAttendanceRepository;
use LiveLMS\CourseBundle\Repository\CCalendarEventAttachmentRepository;
use LiveLMS\CourseBundle\Repository\CDocumentRepository;
use LiveLMS\CourseBundle\Repository\CForumAttachmentRepository;
use LiveLMS\CourseBundle\Repository\CForumRepository;
use LiveLMS\CourseBundle\Repository\CLpCategoryRepository;
use LiveLMS\CourseBundle\Repository\CLpRepository;
use LiveLMS\CourseBundle\Repository\CQuizQuestionCategoryRepository;
use LiveLMS\CourseBundle\Repository\CQuizQuestionRepository;
use LiveLMS\CourseBundle\Repository\CStudentPublicationCommentRepository;
use LiveLMS\CourseBundle\Repository\CStudentPublicationCorrectionRepository;
use LiveLMS\CourseBundle\Repository\CStudentPublicationRepository;
use LiveLMS\CourseBundle\Repository\CToolRepository;
use LiveLMS\LtiBundle\Repository\ExternalToolRepository;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Sylius\Bundle\SettingsBundle\Form\Factory\SettingsFormFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

trait ControllerTrait
{
    protected ContainerInterface $container;

    public static function getSubscribedServices(): array
    {
        $services = AbstractController::getSubscribedServices();
        $services['translator'] = TranslatorInterface::class;
        $services['glide'] = GlideHelper::class;
        // $services['livelms_settings.form_factory.settings'] = SettingsFormFactory::class;

        $services[] = SettingsManager::class;
        $services[] = MessageAttachmentRepository::class;
        $services[] = ResourceFactory::class;
        $services[] = ResourceNodeRepository::class;
        $services[] = SettingsFormFactory::class;
        $services[] = UserHelper::class;

        /*
            The following classes are needed in order to load the resources files when using the /r/ path
            For example: http://my.chamilomaster.net/r/agenda/event_attachments/96/download?cid=1&sid=0&gid=0
            Then the repository CCalendarEventAttachmentRepository need to be added here,
            because it was set in the tools.yml like this:
            livelms_core.tool.agenda:
                (...)
                event_attachments:
                    repository: LiveLMS\CourseBundle\Repository\CCalendarEventAttachmentRepository
        */
        $services[] = CAnnouncementRepository::class;
        $services[] = CAnnouncementAttachmentRepository::class;
        $services[] = CAttendanceRepository::class;
        $services[] = CCalendarEventAttachmentRepository::class;
        $services[] = CDocumentRepository::class;
        $services[] = CForumRepository::class;
        $services[] = CForumAttachmentRepository::class;
        $services[] = CLpRepository::class;
        $services[] = CLpCategoryRepository::class;
        $services[] = CToolRepository::class;
        $services[] = CQuizQuestionRepository::class;
        $services[] = CQuizQuestionCategoryRepository::class;
        $services[] = CStudentPublicationRepository::class;
        $services[] = CStudentPublicationCommentRepository::class;
        $services[] = CStudentPublicationCorrectionRepository::class;
        $services[] = ExternalToolRepository::class;
        $services[] = IllustrationRepository::class;

        return $services;
    }

    public function getRequest(): ?Request
    {
        return $this->container->get('request_stack')->getCurrentRequest();
    }

    public function abort(string $message = ''): void
    {
        throw new NotFoundHttpException($message);
    }

    /**
     * Translator shortcut.
     */
    public function trans(string $variable): string
    {
        /** @var TranslatorInterface $translator */
        $translator = $this->container->get('translator');

        return $translator->trans($variable);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getGlide(): GlideHelper
    {
        return $this->container->get('glide');
    }

    public function getAccessUrl(): ?AccessUrl
    {
        $urlId = $this->getRequest()->getSession()->get('access_url_id');

        return $this->container->get('doctrine')->getRepository(AccessUrl::class)->find($urlId);
    }

    protected function getSettingsManager(): SettingsManager
    {
        return $this->container->get(SettingsManager::class);
    }

    protected function getSettingsFormFactory()
    {
        return $this->container->get(SettingsFormFactory::class);
    }

    /**
     * @return array<int, int>
     */
    protected function getRange(Request $request, int $fileSize): array
    {
        $range = $request->headers->get('Range');

        if ($range) {
            [, $range] = explode('=', $range, 2);
            [$start, $end] = explode('-', $range);

            $start = (int) $start;
            $end = ('' === $end) ? $fileSize - 1 : (int) $end;

            $length = $end - $start + 1;
        } else {
            $start = 0;
            $end = $fileSize - 1;
            $length = $fileSize;
        }

        return [$start, $end, $length];
    }

    /**
     * @param resource $stream
     */
    protected function echoBuffer($stream, int $start, int $length): void
    {
        fseek($stream, $start);

        $bytesSent = 0;

        while ($bytesSent < $length && !feof($stream)) {
            $buffer = fread($stream, min(1024 * 8, $length - $bytesSent));

            echo $buffer;

            $bytesSent += \strlen($buffer);
        }

        fclose($stream);
    }
}
