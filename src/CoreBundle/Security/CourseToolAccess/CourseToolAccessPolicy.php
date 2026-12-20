<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Security\CourseToolAccess;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\ResourceNode;
use LiveLMS\CourseBundle\Entity\CTool;

/** Old course trees can still contain archived discussions and their files. */
final readonly class CourseToolAccessPolicy
{
    public const array RETIRED_TYPES = ['forums', 'forum_categories', 'forum_threads', 'forum_posts', 'forum_attachments'];

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {}

    public function canAccessNode(ResourceNode $node): bool
    {
        for ($ancestor = $node; null !== $ancestor; $ancestor = $ancestor->getParent()) {
            $type = $ancestor->getResourceType()->getTitle();
            if (\in_array($type, self::RETIRED_TYPES, true)) {
                return false;
            }
            if ('links' === $type && null !== $ancestor->getId()) {
                $tool = $this->entityManager->getRepository(CTool::class)->findOneBy(['resourceNode' => $ancestor]);
                if ($tool instanceof CTool && 'forum' === $tool->getTool()->getTitle()) {
                    return false;
                }
            }
        }

        return true;
    }
}
