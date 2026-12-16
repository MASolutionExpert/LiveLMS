<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Join;
use LiveLMS\CoreBundle\Controller\BaseController;
use LiveLMS\CoreBundle\Helpers\AccessUrlHelper;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class BranchController extends BaseController
{
    #[Route('/admin/branches/with-counts', name: 'admin_branches_with_counts', methods: ['GET'])]
    public function withCounts(EntityManagerInterface $em, AccessUrlHelper $accessUrlHelper): JsonResponse
    {
        $accessUrlId = $accessUrlHelper->getCurrent()?->getId();
        if (null === $accessUrlId) {
            return $this->json([]);
        }
        $qb = $em->createQueryBuilder();
        $qb->select('b.id, b.title, b.description, COUNT(r.id) AS roomCount')
            ->from('LiveLMS\CoreBundle\Entity\Branch', 'b')
            ->leftJoin('LiveLMS\CoreBundle\Entity\Room', 'r', Join::ON, 'r.branch = b.id')
            ->where('IDENTITY(b.url) = :accessUrlId')
            ->setParameter('accessUrlId', $accessUrlId)
            ->groupBy('b.id')
            ->orderBy('b.title', 'ASC')
        ;

        return $this->json($qb->getQuery()->getArrayResult());
    }
}
