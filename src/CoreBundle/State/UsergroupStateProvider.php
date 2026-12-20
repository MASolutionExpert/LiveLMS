<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Exception;
use LiveLMS\CoreBundle\Entity\Usergroup;
use LiveLMS\CoreBundle\Repository\Node\IllustrationRepository;
use LiveLMS\CoreBundle\Repository\Node\UsergroupRepository;
use LiveLMS\CoreBundle\Security\Authorization\Voter\UsergroupVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @template-implements ProviderInterface<Usergroup>
 */
final class UsergroupStateProvider implements ProviderInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly UsergroupRepository $usergroupRepository,
        private readonly IllustrationRepository $illustrationRepository
    ) {}

    /**
     * @return list<Usergroup>|Usergroup
     *
     * @throws Exception
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|Usergroup
    {
        $operationName = $operation->getName();
        if ('get_usergroup' === $operationName) {
            $groupId = $uriVariables['id'] ?? null;

            if (!$groupId) {
                throw new Exception("Group ID is required for 'get_usergroup' operation");
            }

            $group = $this->usergroupRepository->findGroupById($groupId);

            if (!$group || Usergroup::NORMAL_CLASS !== $group->getGroupType()) {
                throw new NotFoundHttpException('Group not found.');
            }

            // A closed group is readable by its members and admins only, as
            // main/social/group_topics.php did in 1.11.x. An open one stays readable.
            if (Usergroup::GROUP_PERMISSION_CLOSED === (int) $group->getVisibility()
                && !$this->security->isGranted(UsergroupVoter::VIEW, $group)
            ) {
                throw new AccessDeniedException('You are not allowed to view this group.');
            }

            $this->setGroupDetails($group);

            return $group;
        }

        if ('search_usergroups' === $operationName) {
            $searchTerm = $context['filters']['search'] ?? '';
            $groups = $this->usergroupRepository->searchGroups($searchTerm);
            foreach ($groups as $group) {
                $this->setGroupDetails($group);
            }

            return $groups;
        }

        return [];
    }

    public function supports(Operation $operation, array $uriVariables = [], array $context = []): bool
    {
        return Usergroup::class === $operation->getClass();
    }

    private function setGroupDetails(Usergroup $group): void
    {
        $memberCount = $this->usergroupRepository->countMembers($group->getId());
        $group->setMemberCount($memberCount);

        if ($this->illustrationRepository->hasIllustration($group)) {
            $picture = $this->illustrationRepository->getIllustrationUrl($group);
            $group->setPictureUrl($picture);
        }
    }
}
