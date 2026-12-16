<?php

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service\Update;

use LiveLMS\CoreBundle\Service\Update\UpdateConfiguration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UpdateConfigurationTest extends TestCase
{
    private const string MANIFEST_URL = 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json';

    public function testUpdateChannelIsDisabledUntilConfigured(): void
    {
        $configuration = new UpdateConfiguration('prod');

        self::assertNull($configuration->getDefaultManifestSource());
        self::assertNull($configuration->getOfficialManifestSource());
        self::assertSame('', $configuration->getOfficialManifestOrigin());
        self::assertFalse($configuration->isAllowedOfficialManifestUrl(self::MANIFEST_URL));
        self::assertFalse($configuration->allowsDevelopmentUpdateTools());
        self::assertFalse($configuration->allowsLocalPaths());
        self::assertFalse($configuration->allowsSkipSignature());
    }

    public function testConfiguredLiveLmsManifestDefinesTheOnlyAllowedUpdateOriginAndPath(): void
    {
        $configuration = new UpdateConfiguration('prod', null, self::MANIFEST_URL);

        self::assertSame(self::MANIFEST_URL, $configuration->getDefaultManifestSource());
        self::assertSame(self::MANIFEST_URL, $configuration->getOfficialManifestSource());
        self::assertSame('https://raw.githubusercontent.com', $configuration->getOfficialManifestOrigin());
        self::assertTrue($configuration->isAllowedOfficialManifestUrl(self::MANIFEST_URL));
        self::assertTrue($configuration->isAllowedOfficialManifestUrl('https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/channels/latest-unstable.json'));
        self::assertTrue($configuration->isAllowedOfficialUpdateUrl('https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/assets/livelms-0.1.0.zip'));
        self::assertTrue($configuration->isAllowedOfficialUpdateUrl('https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/sign/livelms-0.1.0.zip.minisig'));
    }

    public function testOfficialUpdateUrlsRejectProtocolHostPathAndCredentialChanges(): void
    {
        $configuration = new UpdateConfiguration('prod', null, self::MANIFEST_URL);

        self::assertFalse($configuration->isAllowedOfficialManifestUrl('http://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'));
        self::assertFalse($configuration->isAllowedOfficialManifestUrl('https://example.org/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'));
        self::assertFalse($configuration->isAllowedOfficialManifestUrl('https://raw.githubusercontent.com.example.org/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'));
        self::assertFalse($configuration->isAllowedOfficialManifestUrl('https://user@raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'));
        self::assertFalse($configuration->isAllowedOfficialUpdateUrl('https://raw.githubusercontent.com/other/project/main/updates/assets/package.zip'));
        self::assertFalse($configuration->isAllowedOfficialUpdateUrl('https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/other/package.zip'));
        self::assertFalse($configuration->isAllowedOfficialUpdateUrl('http://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/assets/package.zip'));
    }

    #[DataProvider('enabledBooleanValues')]
    public function testDevelopmentToolsCanBeEnabledFromServerEnvironmentValue(string $value): void
    {
        $configuration = new UpdateConfiguration('dev', $value);

        self::assertTrue($configuration->allowsDevelopmentUpdateTools());
        self::assertTrue($configuration->allowsLocalPaths());
        self::assertTrue($configuration->allowsSkipSignature());
        self::assertNotNull($configuration->getLocalTestManifestSource());
        self::assertNotNull($configuration->getLocalTestPackagePath());
    }

    public static function enabledBooleanValues(): iterable
    {
        yield 'one' => ['1'];

        yield 'true' => ['true'];

        yield 'yes' => ['yes'];

        yield 'on' => ['on'];

        yield 'uppercase' => ['TRUE'];
    }

    public function testUnknownDevelopmentValueFailsClosed(): void
    {
        $configuration = new UpdateConfiguration('dev', 'invalid');

        self::assertFalse($configuration->allowsDevelopmentUpdateTools());
    }
}
