<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CourseBundle\Repository;

use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\ResourceInterface;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CoreBundle\Repository\ResourceWithLinkInterface;
use LiveLMS\CourseBundle\Entity\CLpCategory;
use Symfony\Component\Routing\RouterInterface;

/**
 * @extends ResourceRepository<CLpCategory>
 */
final class CLpCategoryRepository extends ResourceRepository implements ResourceWithLinkInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CLpCategory::class);
    }

    public function getLink(ResourceInterface $resource, RouterInterface $router, array $extraParams = []): string
    {
        $params = [
            'id' => $resource->getResourceIdentifier(),
            'action' => 'view_category',
        ];
        if (!empty($extraParams)) {
            $params = array_merge($params, $extraParams);
        }

        return '/main/lp/lp_controller.php?'.http_build_query($params);
    }
}
