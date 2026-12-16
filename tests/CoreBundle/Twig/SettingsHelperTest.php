<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Twig;

use LiveLMS\CoreBundle\Twig\SettingsHelper;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;
use Sylius\Bundle\SettingsBundle\Model\SettingsInterface;

class SettingsHelperTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testGetSettings(): void
    {
        self::bootKernel();

        $helper = self::getContainer()->get(SettingsHelper::class);

        $settings = $helper->getSettings('admin');

        $this->assertInstanceOf(SettingsInterface::class, $settings);
        $this->assertSame('livelms_settings', $helper->getName());

        $defaultTheme = $helper->getSettingsParameter('platform.institution');

        $this->assertSame('LiveLMS', $defaultTheme);
    }
}
