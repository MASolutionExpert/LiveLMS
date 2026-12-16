<?php

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service\Update;

use LiveLMS\CoreBundle\Service\Update\Dto\UpdateManifest;
use LiveLMS\CoreBundle\Service\Update\UpdateConfiguration;
use LiveLMS\CoreBundle\Service\Update\UpdateTrustedKeyring;
use PHPUnit\Framework\TestCase;

use const JSON_THROW_ON_ERROR;

final class UpdateTrustedKeyringTest extends TestCase
{
    private const string KEY_ID = 'A1B2C3D4E5F60718';
    private const string PUBLIC_KEY = 'RWS7dGVzdC1wdWJsaWMta2V5LWZha2U=';

    public function testNoExternalReleaseKeyIsTrustedByDefault(): void
    {
        $keyring = new UpdateTrustedKeyring(new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'));

        self::assertFalse($keyring->hasTrustedPublicKeys());
        self::assertSame([], $keyring->getTrustedKeyIds());
        self::assertNull($keyring->getPublicKeyForManifest($this->createManifest(self::KEY_ID)));
    }

    public function testExplicitlyConfiguredLiveLmsReleaseKeyIsTrusted(): void
    {
        $configuredKeys = json_encode([
            'livelms-release-2026' => ['keyId' => self::KEY_ID, 'publicKey' => self::PUBLIC_KEY],
        ], JSON_THROW_ON_ERROR);
        $keyring = new UpdateTrustedKeyring(new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'), $configuredKeys);

        self::assertTrue($keyring->hasTrustedPublicKeys());
        self::assertSame([self::KEY_ID], $keyring->getTrustedKeyIds());
        self::assertSame(self::PUBLIC_KEY, $keyring->getPublicKeyForManifest($this->createManifest(self::KEY_ID)));
    }

    public function testUnknownManifestKeyIdIsRejected(): void
    {
        $configuredKeys = json_encode([
            'livelms-release-2026' => ['keyId' => self::KEY_ID, 'publicKey' => self::PUBLIC_KEY],
        ], JSON_THROW_ON_ERROR);
        $keyring = new UpdateTrustedKeyring(new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'), $configuredKeys);

        self::assertNull($keyring->getPublicKeyForManifest($this->createManifest('0000000000000000')));
    }

    public function testDevelopmentKeyIsTrustedOnlyWhenDevelopmentToolsAreEnabled(): void
    {
        $production = new UpdateTrustedKeyring(new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'));
        $development = new UpdateTrustedKeyring(new UpdateConfiguration('dev', 'true'));

        self::assertFalse($production->hasTrustedPublicKeys());
        self::assertSame(['BD33C3A79B0937B9'], $development->getTrustedKeyIds());
    }

    public function testMalformedConfiguredKeysFailClosed(): void
    {
        $keyring = new UpdateTrustedKeyring(new UpdateConfiguration('prod', null, 'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/latest-stable.json'), '{not-json');

        self::assertFalse($keyring->hasTrustedPublicKeys());
    }

    private function createManifest(?string $keyId = null): UpdateManifest
    {
        return new UpdateManifest(
            'stable',
            '0.1.0',
            '2026-12-16T00:00:00+00:00',
            'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/assets/livelms-0.1.0.zip',
            str_repeat('a', 64),
            'minisign',
            'https://raw.githubusercontent.com/MASolutionExpert/LiveLMS/main/updates/sign/livelms-0.1.0.zip.minisig',
            $keyId,
            ['php' => '>=8.5'],
        );
    }
}
