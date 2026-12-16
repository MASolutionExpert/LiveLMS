<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Controller\Admin;

use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PluginControllerTest extends WebTestCase
{
    use LiveLMSTestTrait;

    public function testIndex(): void
    {
        $client = static::createClient();
        $admin = $this->getUser('admin');
        $client->loginUser($admin);

        $client->request('GET', '/plugins/');

        $content = (string) $client->getResponse()->getContent();

        $this->assertStringContainsString('Plugin', $content);
    }

    public function testAdd(): void
    {
        $client = static::createClient();
        $admin = $this->getUser('admin');
        $client->loginUser($admin);

        $client->request('GET', '/plugins/add');
        $this->assertResponseIsSuccessful();

        $content = (string) $client->getResponse()->getContent();

        $this->assertStringContainsString('Add', $content);
    }
}
