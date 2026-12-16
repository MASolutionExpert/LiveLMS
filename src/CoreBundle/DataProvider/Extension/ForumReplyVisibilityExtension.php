<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\DataProvider\Extension;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\QueryBuilder;
use LiveLMS\CoreBundle\Entity\ResourceFile;
use LiveLMS\CoreBundle\Entity\ResourceNode;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Service\Forum\ForumReplyVisibility;
use LiveLMS\CourseBundle\Entity\CForumAttachment;
use LiveLMS\CourseBundle\Entity\CForumPost;
use Symfony\Bundle\SecurityBundle\Security;

/** Applies the forum participation restriction in addition to existing collection ACLs. */
final readonly class ForumReplyVisibilityExtension implements QueryCollectionExtensionInterface
{
    public function __construct(
        private Security $security,
        private ForumReplyVisibility $visibility,
    ) {}

    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = [],
    ): void {
        if (!\in_array($resourceClass, [CForumPost::class, CForumAttachment::class, ResourceNode::class, ResourceFile::class], true)
            || $this->security->isGranted('ROLE_ADMIN')
        ) {
            return;
        }
        $user = $this->security->getUser();
        $user = $user instanceof User ? $user : null;
        $alias = $queryBuilder->getRootAliases()[0];

        switch ($resourceClass) {
            case CForumPost::class:
                $this->visibility->restrictPosts($queryBuilder, "qv_post.iid = $alias.iid", $user);

                break;

            case CForumAttachment::class:
                $this->visibility->restrictPosts($queryBuilder, "qv_post.iid = IDENTITY($alias.post)", $user);

                break;

            case ResourceNode::class:
                $this->visibility->restrictNodes($queryBuilder, $alias, $user);

                break;

            case ResourceFile::class:
                $nodeAlias = $queryNameGenerator->generateJoinAlias('forum_reply_node');
                $queryBuilder->leftJoin("$alias.resourceNode", $nodeAlias);
                $this->visibility->restrictNodes($queryBuilder, $nodeAlias, $user);

                break;
        }
    }
}
