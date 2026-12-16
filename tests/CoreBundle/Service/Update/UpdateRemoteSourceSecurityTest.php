<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service\Update;

use InvalidArgumentException;
use LiveLMS\CoreBundle\Service\Update\UpdateConfiguration;
use LiveLMS\CoreBundle\Service\Update\UpdateManifestClient;
use LiveLMS\CoreBundle\Service\Update\UpdatePackageDownloader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Translation\IdentityTranslator;

use const JSON_THROW_ON_ERROR;

final class UpdateRemoteSourceSecurityTest extends TestCase
{
    public function testProductionManifestRejectsExternalOriginBeforeRequest(): void
    {
        $httpClient = new MockHttpClient(static function (): never {
            self::fail('HTTP request should not be executed for an external manifest origin.');
        });
        $client = new UpdateManifestClient($httpClient, new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'), new IdentityTranslator());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('official update origin');

        $client->load('https://example.org/latest-stable.json');
    }

    public function testProductionPackageRejectsExternalOriginBeforeRequest(): void
    {
        $httpClient = new MockHttpClient(static function (): never {
            self::fail('HTTP request should not be executed for an external package origin.');
        });
        $downloader = new UpdatePackageDownloader($httpClient, sys_get_temp_dir(), new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'), new IdentityTranslator());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('official update origin');

        $downloader->download('https://example.org/livelms-0.1.0.zip');
    }

    public function testProductionExistingDownloadLookupRejectsExternalOrigin(): void
    {
        $httpClient = new MockHttpClient(static function (): never {
            self::fail('HTTP request should not be executed while checking an external download origin.');
        });
        $downloader = new UpdatePackageDownloader($httpClient, sys_get_temp_dir(), new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'), new IdentityTranslator());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('official update origin');

        $downloader->findExistingDownload('https://example.org/livelms-0.1.0.zip');
    }

    public function testExistingOfficialDownloadCanBeReusedWithoutAnotherHttpRequest(): void
    {
        $projectDir = sys_get_temp_dir().'/livelms-update-existing-'.bin2hex(random_bytes(6));
        $downloadDirectory = $projectDir.'/var/update/downloads';
        mkdir($downloadDirectory, 0775, true);
        $expectedPath = $downloadDirectory.'/livelms-0.1.0.zip';
        file_put_contents($expectedPath, 'already-downloaded-package');

        try {
            $httpClient = new MockHttpClient(static function (): never {
                self::fail('HTTP request should not be executed when reusing a managed download.');
            });
            $downloader = new UpdatePackageDownloader($httpClient, $projectDir, new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'), new IdentityTranslator());

            self::assertSame(
                $expectedPath,
                $downloader->findExistingDownload('https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/assets/livelms-0.1.0.zip'),
            );
        } finally {
            @unlink($expectedPath);
            @rmdir($downloadDirectory);
            @rmdir($projectDir.'/var/update');
            @rmdir($projectDir.'/var');
            @rmdir($projectDir);
        }
    }

    public function testMissingOfficialDownloadReturnsNullWithoutHttpRequest(): void
    {
        $projectDir = sys_get_temp_dir().'/livelms-update-missing-'.bin2hex(random_bytes(6));

        try {
            $httpClient = new MockHttpClient(static function (): never {
                self::fail('HTTP request should not be executed while checking for an existing managed download.');
            });
            $downloader = new UpdatePackageDownloader($httpClient, $projectDir, new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'), new IdentityTranslator());

            self::assertNull(
                $downloader->findExistingDownload('https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/assets/livelms-0.1.0.zip'),
            );
        } finally {
            @rmdir($projectDir);
        }
    }

    public function testOfficialManifestRequestDoesNotFollowRedirects(): void
    {
        $manifest = json_encode([
            'channel' => 'stable',
            'version' => '3.0.1',
            'released_at' => '2026-09-05T22:33:19+00:00',
            'package' => [
                'url' => 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/assets/livelms-0.1.0.zip',
                'sha256' => str_repeat('a', 64),
            ],
        ], JSON_THROW_ON_ERROR);

        $httpClient = new MockHttpClient(static function (string $method, string $url, array $options) use ($manifest): MockResponse {
            self::assertSame('GET', $method);
            self::assertSame('https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json', $url);
            self::assertSame(0, $options['max_redirects']);

            return new MockResponse($manifest);
        });
        $client = new UpdateManifestClient($httpClient, new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'), new IdentityTranslator());

        $result = $client->load('https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json');

        self::assertSame('3.0.1', $result->getVersion());
    }

    public function testOfficialPackageRequestDoesNotFollowRedirects(): void
    {
        $targetDirectory = sys_get_temp_dir().'/livelms-update-security-'.bin2hex(random_bytes(6));

        try {
            $httpClient = new MockHttpClient(static function (string $method, string $url, array $options): MockResponse {
                self::assertSame('GET', $method);
                self::assertSame('https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/assets/livelms-0.1.0.zip', $url);
                self::assertSame(0, $options['max_redirects']);

                return new MockResponse('package-content');
            });
            $downloader = new UpdatePackageDownloader($httpClient, sys_get_temp_dir(), new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'), new IdentityTranslator());

            $packagePath = $downloader->download(
                'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/assets/livelms-0.1.0.zip',
                $targetDirectory,
            );

            self::assertSame('package-content', file_get_contents($packagePath));
        } finally {
            if (is_dir($targetDirectory)) {
                foreach (glob($targetDirectory.'/*') ?: [] as $file) {
                    @unlink($file);
                }
                @rmdir($targetDirectory);
            }
        }
    }
}
