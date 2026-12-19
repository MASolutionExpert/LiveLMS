<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Helpers;

use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Repository\PermissionRelRoleRepository;
use LiveLMS\CoreBundle\Repository\RoleRepository;
use LiveLMS\CoreBundle\Security\CourseCreationAccess;

class PermissionHelper
{
    public function __construct(
        private PermissionRelRoleRepository $permissionRelRoleRepository,
        private RoleRepository $roleRepository,
        private SessionManagerApiScope $sessionScope,
    ) {}

    /**
     * Evaluate explicitly assigned platform roles, without inheriting Symfony's role hierarchy.
     * An HR manager must not receive a teacher's permissions merely because ROLE_HR
     * inherits ROLE_TEACHER for other purposes.
     */
    public function hasPermissionForUser(string $permissionSlug, User $user): bool
    {
        $roles = array_map(static fn (string $role): string => substr($role, 5), $user->assignedPlatformRoles());

        return [] !== $roles && $this->hasPermission($permissionSlug, $roles);
    }

    public function managesCourse(User $actor, int $courseId, ?int $sessionId): bool
    {
        return \in_array('ROLE_SESSION_MANAGER', $actor->assignedPlatformRoles(), true)
            && $this->sessionScope->includesCourse($actor, $courseId, $sessionId);
    }

    public function courseCreationAccess(User $user): CourseCreationAccess
    {
        $roles = $user->assignedPlatformRoles();

        return match (true) {
            \in_array('ROLE_GLOBAL_ADMIN', $roles, true), \in_array('ROLE_ADMIN', $roles, true) => CourseCreationAccess::Administrator,
            \in_array('ROLE_TEACHER', $roles, true) => CourseCreationAccess::Teacher,
            \in_array('ROLE_LMS_OPERATOR', $roles, true) => CourseCreationAccess::Operator,
            $this->hasPermissionForUser('course:create', $user) => CourseCreationAccess::Delegated,
            default => CourseCreationAccess::Denied,
        };
    }

    /**
     * Returns the list of role codes currently stored in the 'role' table,
     * excluding internal roles like ANONYMOUS (not assignable).
     *
     * @return string[]
     */
    public function getUserRoles(): array
    {
        $qb = $this->roleRepository->createQueryBuilder('r')
            ->where('r.code <> :anon')
            ->setParameter('anon', 'ANONYMOUS')
            ->orderBy('r.constantValue', 'ASC')
        ;

        $roles = $qb->getQuery()->getResult();

        return array_map(static fn ($r) => $r->getCode(), $roles);
    }

    /**
     * Checks if any of the given roles has the specified permission slug.
     *
     * @param string   $permissionSlug The permission slug to check (e.g. "user:create")
     * @param string[] $roles          a list of role codes to check against
     *
     * @return bool true if at least one role has the permission, false otherwise
     */
    public function hasPermission(string $permissionSlug, array $roles): bool
    {
        if ([] === $roles || '' === trim($permissionSlug)) {
            return false;
        }

        $queryBuilder = $this->permissionRelRoleRepository->createQueryBuilder('prr')
            ->select('1')
            ->setMaxResults(1)
            ->innerJoin('prr.permission', 'p')
            ->innerJoin('prr.role', 'r')
            ->where('p.slug = :permissionSlug')
            ->andWhere('r.code IN (:roles)')
            ->andWhere('prr.changeable = :changeable')
            ->setParameter('permissionSlug', $permissionSlug)
            ->setParameter('roles', $roles)
            ->setParameter('changeable', true)
        ;

        return null !== $queryBuilder->getQuery()->getOneOrNullResult();
    }
}
