<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Tool;

use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\PersonalFile;
use LiveLMS\CoreBundle\Entity\Tool;
use LiveLMS\CoreBundle\Tool\AbstractTool;
use LiveLMS\CoreBundle\Tool\GlobalTool;
use LiveLMS\CoreBundle\Tool\ToolChain;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;

class ToolChainTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testGetToolFromName(): void
    {
        self::bootKernel();

        $toolChain = self::getContainer()->get(ToolChain::class);

        $tool = $toolChain->getToolFromName('global');

        $this->assertInstanceOf(AbstractTool::class, $tool);
        $this->assertInstanceOf(GlobalTool::class, $tool);
    }

    public function testResourceType(): void
    {
        self::bootKernel();

        $toolChain = self::getContainer()->get(ToolChain::class);

        $tool = $toolChain->getToolFromName('global');
        $entity = $tool->getEntityByResourceType('urls');
        $this->assertSame($entity, AccessUrl::class);

        $typeName = 'urls';
        $type = $tool->getTypeNameByEntity(AccessUrl::class);
        $this->assertSame($typeName, $type);

        $type = $toolChain->getResourceTypeNameByEntity(AccessUrl::class);
        $this->assertSame($typeName, $type);

        $typeName = 'files';

        $tool = $toolChain->getToolFromName('user');
        $type = $tool->getTypeNameByEntity(PersonalFile::class);
        $this->assertSame($typeName, $type);

        $type = $toolChain->getResourceTypeNameByEntity(PersonalFile::class);
        $this->assertSame($typeName, $type);

        $type = $toolChain->getResourceTypeNameByEntity('test');
        $this->assertNull($type);
    }

    public function testSetToolPermissions(): void
    {
        self::bootKernel();

        $toolChain = self::getContainer()->get(ToolChain::class);

        $em = $this->getEntityManager();
        $toolRepo = $em->getRepository(Tool::class);
        $agendaTool = $toolRepo->findOneBy(['title' => 'agenda']);
        $this->assertNotNull($agendaTool);

        $toolChain->setToolPermissions($agendaTool);
    }

    public function testGetTools(): void
    {
        self::bootKernel();

        $toolChain = self::getContainer()->get(ToolChain::class);

        $tools = [...$toolChain->getTools()];

        foreach ($tools as $tool) {
            $name = $tool->getTitle();
            $this->assertNotEmpty($name);

            $link = $tool->getLink();
            $this->assertNotEmpty($tool->getCategory());
            $this->assertNotEmpty($tool->getIcon());
            $this->assertNotEmpty($link, \sprintf('Link for tool %s is empty', $name));

            $types = $tool->getResourceTypes();
            // $icon = $tool->getIcon();
            // $this->assertNotEmpty($icon, sprintf("Icons for tool %s doesnt exists", $name));
            // $em = $this->getEntityManager();
            /*if (!empty($types)) {
                foreach ($types as $entityName) {
                    $repo = $em->getRepository($entityName);
                    //var_dump($repo->getClassName());
                    $msg = sprintf(
                        'Error in tool %s, entity: %s repo: %s not instance of ResourceRepository',
                        $name,
                        $entityName,
                        \get_class($repo)
                    );
                    $this->assertInstanceOf(ResourceRepository::class, $repo, $msg);
                }
            }*/
        }

        $this->assertTrue(\count($tools) > 0);
    }

    public function testCreateToolsIsIdempotent(): void
    {
        self::bootKernel();

        $toolChain = self::getContainer()->get(ToolChain::class);
        $countBefore = \count([...$toolChain->getTools()]);

        $toolChain->createTools();

        $this->assertCount($countBefore, [...$toolChain->getTools()]);
    }
}
