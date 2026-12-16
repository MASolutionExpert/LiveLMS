<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Repository\Node;

use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Repository\Node\AccessUrlRepository;
use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class AccessUrlRepositoryTest extends KernelTestCase
{
    use LiveLMSTestTrait;

    public function testAdminInAccessUrl(): void
    {
        self::bootKernel();
        $accessUrl = $this->getAccessUrl();
        $admin = $this->getUser('admin');

        $hasUser = $accessUrl->hasUser($admin);

        $this->assertTrue($hasUser);
    }

    public function testSetCourses(): void
    {
        self::bootKernel();

        $repo = self::getContainer()->get(AccessUrlRepository::class);

        $admin = $this->getUser('admin');

        $accessUrl = (new AccessUrl())
            ->setUrl('https://example.org')
            ->setActive(1)
            ->setCreator($admin)
        ;
        $repo->create($accessUrl);

        /** @var AccessUrl $accessUrl */
        $accessUrl = $repo->find($accessUrl->getId());

        $course = $this->createCourse('test');
        $accessUrl->addCourse($course);

        $this->getEntityManager()->flush();

        $this->assertSame(1, $accessUrl->getCourses()->count());
    }
}
