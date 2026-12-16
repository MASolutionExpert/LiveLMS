<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\Api;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\SkillRelUser;
use LiveLMS\CoreBundle\Repository\AssetRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class UserSkillsController
{
    public function __invoke(Request $request, EntityManagerInterface $entityManager, AssetRepository $assetRepository): JsonResponse
    {
        $userId = $request->attributes->get('id');
        $skillRelUserRepository = $entityManager->getRepository(SkillRelUser::class);

        $skillRelUsers = $skillRelUserRepository->findBy([
            'user' => $userId,
            'status' => SkillRelUser::STATUS_ACQUIRED,
        ]);

        $skillsData = [];
        foreach ($skillRelUsers as $skillRelUser) {
            $skillAsset = $skillRelUser->getSkill()->getAsset();

            $skillData = [
                'id' => $skillRelUser->getSkill()->getId(),
                'name' => $skillRelUser->getSkill()->getTitle(),
                'image' => $skillAsset ? $assetRepository->getAssetUrl($skillAsset) : '',
            ];
            $skillsData[] = $skillData;
        }

        return new JsonResponse($skillsData);
    }
}
