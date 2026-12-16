<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Controller\Api;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Cache\DocumentListCacheInvalidator;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CourseBundle\Entity\CDocument;
use LiveLMS\CourseBundle\Repository\CDocumentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

#[AsController]
class UpdateVisibilityDocument extends AbstractController
{
    public function __construct(
        private readonly CidReqHelper $cidReqHelper,
        private readonly EntityManagerInterface $em,
        private readonly RequestStack $requestStack,
        private readonly DocumentListCacheInvalidator $cacheInvalidator,
    ) {}

    public function __invoke(CDocument $document, CDocumentRepository $repo): CDocument
    {
        $request = $this->requestStack->getCurrentRequest();

        $cid = $request?->query->getInt('cid', 0) ?? 0;
        $sid = $request?->query->getInt('sid', 0) ?? 0;

        $courseFromHelper = $this->cidReqHelper->getCourseEntity();
        $sessionFromHelper = $this->cidReqHelper->getSessionEntity();

        $courseId = $courseFromHelper?->getId() ?? $cid;
        $sessionId = $sessionFromHelper?->getId() ?? $sid;

        $course = $courseId > 0 ? $this->em->getRepository(Course::class)->find($courseId) : null;
        $session = $sessionId > 0 ? $this->em->getRepository(Session::class)->find($sessionId) : null;

        if (null === $course) {
            throw new BadRequestHttpException('Course context is required to toggle visibility.');
        }

        $repo->toggleVisibilityPublishedDraft($document, $course, $session);
        $this->cacheInvalidator->invalidate();

        return $document;
    }
}
