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
use LiveLMS\CoreBundle\Security\CourseToolAccess\CourseToolAccessPolicy;
use LiveLMS\CourseBundle\Entity\CTool;

/** Additional restriction on generic resource collection queries, before count and pagination. */
final readonly class CourseToolAccessExtension implements QueryCollectionExtensionInterface
{
    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = [],
    ): void {
        if (!\in_array($resourceClass, [ResourceNode::class, ResourceFile::class], true)) {
            return;
        }
        $node = $queryBuilder->getRootAliases()[0];
        if (ResourceNode::class !== $resourceClass) {
            $file = $node;
            $node = $queryNameGenerator->generateJoinAlias('course_tool_access_node');
            $queryBuilder->leftJoin("$file.resourceNode", $node);
        }
        $typeParam = $queryNameGenerator->generateParameterName('course_tool_forum_types');
        $toolParam = $queryNameGenerator->generateParameterName('course_tool_forum');
        $queryBuilder->setParameter($typeParam, CourseToolAccessPolicy::RETIRED_TYPES)->setParameter($toolParam, 'forum');
        $forumPath = "(cta_forum.id = $node.id OR (cta_forum.path IS NOT NULL AND LOCATE(cta_forum.path, $node.path) = 1))";
        $toolPath = "(cta_tool_node.id = $node.id OR (cta_tool_node.path IS NOT NULL AND LOCATE(cta_tool_node.path, $node.path) = 1))";
        $forumWhere = "cta_forum_type.title IN (:$typeParam) AND $forumPath";
        $toolWhere = "cta_tool_model.title = :$toolParam AND $toolPath";
        $queryBuilder->andWhere(
            'NOT EXISTS (SELECT cta_forum.id FROM '.ResourceNode::class.' cta_forum'
            .' JOIN cta_forum.resourceType cta_forum_type WHERE '.$forumWhere.')'
        )->andWhere(
            'NOT EXISTS (SELECT cta_tool.iid FROM '.CTool::class.' cta_tool'
            .' JOIN cta_tool.resourceNode cta_tool_node JOIN cta_tool.tool cta_tool_model WHERE '.$toolWhere.')'
        );
    }
}
