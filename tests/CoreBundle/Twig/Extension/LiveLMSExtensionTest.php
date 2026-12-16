<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Twig\Extension;

use LiveLMS\CoreBundle\Twig\Extension\LiveLMSExtension;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;

class LiveLMSExtensionTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testGetIllustration(): void
    {
        self::bootKernel();

        $extension = self::getContainer()->get(LiveLMSExtension::class);

        $user = $this->createUser('test');
        $illustrationUrl = $extension->getIllustration($user);

        // The placeholder for a user with no picture, per UserRepository.
        $this->assertSame('/img/user_default.svg', $illustrationUrl);
    }
}
