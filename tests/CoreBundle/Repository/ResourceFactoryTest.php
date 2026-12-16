<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Repository;

use InvalidArgumentException;
use LiveLMS\CoreBundle\Repository\ResourceFactory;
use LiveLMS\CoreBundle\Repository\ResourceRepository;
use LiveLMS\CourseBundle\Repository\CDocumentRepository;
use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ResourceFactoryTest extends WebTestCase
{
    use LiveLMSTestTrait;

    public function testGetRepositoryService(): void
    {
        self::bootKernel();
        $factory = self::getContainer()->get(ResourceFactory::class);

        $this->expectException(InvalidArgumentException::class);
        $factory->getRepositoryService('aaa', 'bbb');

        $repository = $factory->getRepositoryService('document', 'files');

        $this->assertInstanceOf(ResourceRepository::class, $repository);
        $this->assertInstanceOf(CDocumentRepository::class, $repository);

        $this->expectException(InvalidArgumentException::class);
        $factory->getRepositoryService('document', 'xxx');

        $this->expectException(InvalidArgumentException::class);
        $factory->getRepositoryService('xxx', 'xxx');
    }
}
