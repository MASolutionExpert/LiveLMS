<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\ResourceNode;
use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CoreBundle\Service\Assignment\MobileAssignmentSubmissionAccess;
use LiveLMS\CoreBundle\Service\Gradebook\GradebookLinkManager;
use LiveLMS\CoreBundle\State\Gradebook\GradebookLinkResourceResolver;
use LiveLMS\CourseBundle\Entity\CStudentPublication;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

/**
 * @implements ProcessorInterface<CStudentPublication, void>
 */
final class CStudentPublicationDeleteProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GradebookLinkManager $gradebookLinkManager,
        private readonly CidReqHelper $cidReqHelper,
        private readonly MobileAssignmentSubmissionAccess $submissionAccess,
    ) {}

    public function process($data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        if (!$data instanceof CStudentPublication) {
            return;
        }

        $contextCourse = $this->cidReqHelper->getCourseEntity();
        if (null !== $contextCourse && !$this->submissionAccess->hasExactCourseSessionLink(
            $data,
            $contextCourse,
            $this->cidReqHelper->getSessionEntity(),
        )) {
            throw new AccessDeniedHttpException('The publication does not belong to the current course context.');
        }

        $node = $data->hasResourceNode() ? $data->getResourceNode() : null;
        $resourceLink = $data->getFirstResourceLink();
        $course = $resourceLink->getCourse();
        $publicationId = (int) ($data->getIid() ?? 0);

        $this->em->beginTransaction();

        try {
            try {
                $this->em->refresh($data);
            } catch (Throwable) {
            }

            if ('folder' === $data->getFiletype()
                && !$this->em->getRepository(CStudentPublication::class)->lockFolderForDeletion($publicationId)
            ) {
                throw new ConflictHttpException('This assignment has session copies or no longer exists. Remove the session copies before deleting the original.');
            }

            if ($publicationId > 0) {
                $this->gradebookLinkManager->removeAllCourseLinks(
                    $course,
                    GradebookLinkResourceResolver::LINK_STUDENT_PUBLICATION,
                    $publicationId,
                );
            }

            $this->em->remove($data);
            $this->em->flush();

            if ($node instanceof ResourceNode) {
                foreach ($node->getResourceLinks() as $link) {
                    $this->em->remove($link);
                }
                $this->em->flush();

                foreach ($node->getResourceFiles() as $file) {
                    $this->em->remove($file);
                }
                $this->em->flush();
            }

            $this->em->commit();
        } catch (Throwable $e) {
            $this->em->rollback();

            throw $e;
        }
    }
}
