<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Repository;

use DateTime;
use LiveLMS\CoreBundle\Entity\PageCategory;
use LiveLMS\CoreBundle\Repository\PageCategoryRepository;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;

class PageCategoryRepositoryTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testCreate(): void
    {
        $em = $this->getEntityManager();
        $pageCategoryRepo = self::getContainer()->get(PageCategoryRepository::class);
        $defaultCount = $pageCategoryRepo->count([]);

        $user = $this->getAdmin();
        $category = (new PageCategory())
            ->setCreator($user)
            ->setTitle('category1')
            ->setType('simple')
            ->setCreatedAt(new DateTime())
            ->setUpdatedAt(new DateTime())
        ;
        $this->assertHasNoEntityViolations($category);
        $em->persist($category);
        $em->flush();

        $this->assertSame($defaultCount + 1, $pageCategoryRepo->count([]));
    }
}
