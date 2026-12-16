<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Controller\Api;

use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CourseBundle\Entity\CLink;
use LiveLMS\CourseBundle\Repository\CLinkRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UpdateVisibilityLink extends AbstractController
{
    public function __construct(
        private readonly CidReqHelper $cidReqHelper,
    ) {}

    public function __invoke(CLink $link, CLinkRepository $repo): CLink
    {
        $repo->toggleVisibilityPublishedDraft(
            $link,
            $this->cidReqHelper->getDoctrineCourseEntity(),
            $this->cidReqHelper->getDoctrineSessionEntity()
        );
        $link->toggleVisibility();

        return $link;
    }
}
