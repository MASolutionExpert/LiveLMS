<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Tool;

use InvalidArgumentException;
use LiveLMS\CoreBundle\Tool\AbstractTool;
use LiveLMS\CoreBundle\Tool\Agenda;
use LiveLMS\CoreBundle\Tool\HandlerCollection;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;

class HandlerCollectionTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testGetCollection(): void
    {
        self::bootKernel();

        $handler = self::getContainer()->get(HandlerCollection::class);

        $collection = $handler->getCollection();

        $this->assertNotEmpty($collection);
    }

    public function testGetHandler(): void
    {
        self::bootKernel();

        $handler = self::getContainer()->get(HandlerCollection::class);

        $this->expectException(InvalidArgumentException::class);
        $handler->getHandler('bla bla');

        $tool = $handler->getHandler('agenda');

        $this->assertInstanceOf(AbstractTool::class, $tool);
        $this->assertInstanceOf(Agenda::class, $tool);
    }

    public function testRepositoryHandlers(): void
    {
        self::bootKernel();

        $handler = self::getContainer()->get(HandlerCollection::class);
        $collection = $handler->getCollection();

        $this->assertTrue(\count($collection) > 0);
    }
}
