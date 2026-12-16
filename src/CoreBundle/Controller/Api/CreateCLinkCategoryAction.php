<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Controller\Api;

use Doctrine\ORM\EntityManager;
use LiveLMS\CoreBundle\Helpers\CidReqHelper;
use LiveLMS\CourseBundle\Entity\CLinkCategory;
use LiveLMS\CourseBundle\Repository\CLinkRepository;
use Symfony\Component\HttpFoundation\Request;

class CreateCLinkCategoryAction extends BaseResourceFileAction
{
    public function __invoke(Request $request, CLinkRepository $repo, EntityManager $em, CidReqHelper $cidReqHelper): CLinkCategory
    {
        $data = json_decode($request->getContent(), true);
        $title = $data['category_title'];
        $description = $data['description'];
        $parentResourceNodeId = $data['parentResourceNodeId'];
        $resourceLinkList = $this->buildResourceLinkListFromContext(
            $cidReqHelper,
            (array) json_decode((string) ($data['resourceLinkList'] ?? '[]'), true),
        );

        $linkCategory = (new CLinkCategory())
            ->setTitle($title)
            ->setDescription($description)
        ;

        $parentNodeId = $this->resolveParentNodeInCurrentCourse($cidReqHelper, $parentResourceNodeId, $em);
        if (null !== $parentNodeId) {
            $linkCategory->setParentResourceNode($parentNodeId);
        }

        if (!empty($resourceLinkList)) {
            $linkCategory->setResourceLinkArray($resourceLinkList);
        }

        return $linkCategory;
    }
}
