<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Migrations;

use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

class MigrationTest extends KernelTestCase
{
    use LiveLMSTestTrait;

    public function testMigrationsStatus(): void
    {
        $kernel = static::createKernel();
        $application = new Application($kernel);

        $command = $application->find('doctrine:migrations:status');
        $commandTester = new CommandTester($command);
        $commandTester->execute([
            // pass arguments to the helper
            '--no-interaction',
        ]);

        $output = $commandTester->getDisplay();
        $this->assertStringContainsString('LiveLMS\CoreBundle\Migrations\Schema\V310', $output);
    }

    public function testMigrationsList(): void
    {
        $kernel = static::createKernel();
        $application = new Application($kernel);

        $command = $application->find('doctrine:migrations:list');
        $commandTester = new CommandTester($command);
        $commandTester->execute([
            // pass arguments to the helper
            '--no-interaction',
        ]);

        $output = $commandTester->getDisplay();
        $this->assertStringContainsString('LiveLMS\CoreBundle\Migrations\Schema\V310', $output);
    }
}
