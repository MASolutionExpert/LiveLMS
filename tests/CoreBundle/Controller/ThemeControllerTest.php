<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Controller;

use League\Flysystem\FilesystemOperator;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class ThemeControllerTest extends WebTestCase
{
    public function testValidAccess(): void
    {
        $client = static::createClient();

        $client->request('GET', '/themes/livelms/colors.css');

        $this->assertResponseIsSuccessful();
    }

    public function testInvalidAccess(): void
    {
        $client = static::createClient();

        $client->request('GET', '/themes/livelms/nonexistent.css');

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testAccessToSystemFiles(): void
    {
        $client = static::createClient();
        $client->request('GET', '/themes/livelms/../../../../../../etc/passwd');

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $client->request('GET', 'themes/livelms/../../../.env');

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /**
     * A theme created on the colors page only has its palette and the logos uploaded there. The
     * files it lacks must come from livelms3, which holds the current LiveLMS favicon and logo,
     * and not from the "livelms" theme, which still holds the previous ones: activating a new
     * theme brought the previous LiveLMS favicon back on every page.
     */
    public function testThemeWithoutItsOwnFilesShowsTheCurrentLiveLMSFaviconAndLogo(): void
    {
        $client = static::createClient();

        /** @var FilesystemOperator $filesystem */
        $filesystem = self::getContainer()->get('oneup_flysystem.themes_filesystem');
        $theme = 'zz-theme-without-files';
        $this->assertFalse($filesystem->directoryExists($theme));

        $currentFavicon = $filesystem->read('livelms3/images/favicon.ico');
        $this->assertNotSame($filesystem->read('livelms/images/favicon.ico'), $currentFavicon, 'Both themes ship a different favicon, or this test proves nothing.');

        $client->request('GET', '/themes/'.$theme.'/images/favicon.ico');
        $this->assertResponseIsSuccessful();
        $this->assertSame($currentFavicon, $client->getInternalResponse()->getContent());

        $client->request('GET', '/themes/'.$theme.'/logo/header');
        $this->assertResponseIsSuccessful();
        $this->assertSame($filesystem->read('livelms3/images/header-logo.svg'), $client->getInternalResponse()->getContent());
    }
}
