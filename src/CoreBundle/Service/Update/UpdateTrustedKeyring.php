<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Update;

use JsonException;
use LiveLMS\CoreBundle\Service\Update\Dto\UpdateManifest;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

use const JSON_THROW_ON_ERROR;

final readonly class UpdateTrustedKeyring
{
    /**
     * Development-only key for local updater integration tests.
     * It is never trusted in production.
     *
     * @var array<string, array{keyId: string, publicKey: string}>
     */
    private const array DEVELOPMENT_MINISIGN_PUBLIC_KEYS = [
        'local-test' => [
            'keyId' => 'BD33C3A79B0937B9',
            'publicKey' => 'RWS5Nwmbp8MzvSf1yf9ndm6DHjE9P8HqOJGdxKy9+lKSbsxfy1/Q5YC1',
        ],
    ];

    public function __construct(
        private UpdateConfiguration $updateConfiguration,
        #[Autowire('%env(default::LIVELMS_UPDATE_TRUSTED_MINISIGN_KEYS)%')]
        private ?string $configuredPublicKeys = null,
    ) {}

    public function getPublicKeyForManifest(UpdateManifest $manifest): ?string
    {
        if ('minisign' !== strtolower((string) $manifest->getSignatureType())) {
            return null;
        }

        $trustedKeys = $this->getTrustedMinisignKeys();
        if ([] === $trustedKeys) {
            return null;
        }

        $manifestKeyId = $manifest->getSignatureKeyId();
        if (null !== $manifestKeyId) {
            foreach ($trustedKeys as $key) {
                if (hash_equals(strtolower($key['keyId']), strtolower($manifestKeyId))) {
                    return $key['publicKey'];
                }
            }

            return null;
        }

        if (1 === \count($trustedKeys)) {
            $firstKey = reset($trustedKeys);

            return \is_array($firstKey) ? $firstKey['publicKey'] : null;
        }

        return null;
    }

    public function hasTrustedPublicKeys(): bool
    {
        return [] !== $this->getTrustedMinisignKeys();
    }

    /**
     * @return string[]
     */
    public function getTrustedKeyIds(): array
    {
        return array_values(array_map(static fn (array $key): string => $key['keyId'], $this->getTrustedMinisignKeys()));
    }

    public function getTrustedPublicKeyFingerprint(): ?string
    {
        $trustedKeys = $this->getTrustedMinisignKeys();
        if ([] === $trustedKeys) {
            return null;
        }

        $firstKey = reset($trustedKeys);
        if (!\is_array($firstKey)) {
            return null;
        }

        return 'minisign:'.$firstKey['keyId'].':sha256:'.substr(hash('sha256', $firstKey['publicKey']), 0, 16);
    }

    /**
     * @return array<string, array{keyId: string, publicKey: string}>
     */
    private function getTrustedMinisignKeys(): array
    {
        $trustedKeys = $this->decodeConfiguredKeys();

        if ($this->updateConfiguration->allowsDevelopmentUpdateTools()) {
            $trustedKeys = array_merge($trustedKeys, self::DEVELOPMENT_MINISIGN_PUBLIC_KEYS);
        }

        return $trustedKeys;
    }

    /**
     * @return array<string, array{keyId: string, publicKey: string}>
     */
    private function decodeConfiguredKeys(): array
    {
        $raw = trim((string) $this->configuredPublicKeys);
        if ('' === $raw) {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        if (!\is_array($decoded)) {
            return [];
        }

        $keys = [];
        foreach ($decoded as $name => $entry) {
            if (!\is_string($name) || !\is_array($entry)) {
                continue;
            }

            $keyId = strtoupper(trim((string) ($entry['keyId'] ?? '')));
            $publicKey = trim((string) ($entry['publicKey'] ?? ''));
            if (!preg_match('/^[A-F0-9]{16}$/', $keyId) || !preg_match('/^[A-Za-z0-9+\/=]+$/', $publicKey)) {
                continue;
            }

            $keys[$name] = ['keyId' => $keyId, 'publicKey' => $publicKey];
        }

        return $keys;
    }
}
