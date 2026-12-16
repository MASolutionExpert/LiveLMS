<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Entity\Listener;

use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Exception\ORMException;
use Event;
use LiveLMS\CoreBundle\Entity\ResourceLink;

class ResourceLinkListener
{
    /**
     * @throws ORMException
     */
    public function postRemove(ResourceLink $resourceLink, PostRemoveEventArgs $args): void
    {
        $resourceNode = $resourceLink->getResourceNode();

        Event::addEvent(
            LOG_RESOURCE_LINK_DELETE,
            LOG_RESOURCE_NODE,
            $resourceNode->getId(),
        );
    }
}
