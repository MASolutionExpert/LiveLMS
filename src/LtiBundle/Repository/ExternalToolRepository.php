<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\LtiBundle\Repository;

use Doctrine\Persistence\ManagerRegistry;
use LiveLMS\CoreBundle\Entity\ResourceInterface;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CoreBundle\Repository\ResourceWithLinkInterface;
use LiveLMS\LtiBundle\Entity\ExternalTool;
use Symfony\Component\Routing\RouterInterface;

class ExternalToolRepository extends ResourceRepository implements ResourceWithLinkInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ExternalTool::class);
    }

    public function getLink(ResourceInterface $resource, RouterInterface $router, array $extraParams = []): string
    {
        $params = [
            'id' => $resource->getResourceIdentifier(),
        ];

        if (!empty($extraParams)) {
            $params = array_merge($params, $extraParams);
        }

        // The ImsLti plugin serves the tool launch, not LtiBundle's disabled livelms_lti_show route.
        return '/plugin/ImsLti/start.php?'.http_build_query($params);
    }
}
