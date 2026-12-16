<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Controller\Api;

use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CourseBundle\Entity\CLinkCategory;
use LiveLMS\CourseBundle\Repository\CLinkCategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
class UpdateVisibilityLinkCategory extends AbstractController
{
    public function __construct(
        private readonly CidReqHelper $cidReqHelper,
    ) {}

    public function __invoke(CLinkCategory $linkCategory, CLinkCategoryRepository $repo): CLinkCategory
    {
        $repo->toggleVisibilityPublishedDraft(
            $linkCategory,
            $this->cidReqHelper->getDoctrineCourseEntity(),
            $this->cidReqHelper->getDoctrineSessionEntity()
        );
        $linkCategory->toggleVisibility();

        return $linkCategory;
    }
}
