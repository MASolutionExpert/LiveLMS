<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Update;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class UpdateConfiguration
{
    private const string LOCAL_TEST_MANIFEST_SOURCE = '/tmp/livelms-update-slow-manifest.json';
    private const string LOCAL_TEST_PACKAGE_PATH = '/tmp/livelms-update-slow.zip';
    private const int DEBUG_SLOW_COPY_MS = 0;
    private const int COMMAND_TIMEOUT_SECONDS = 900;

    public function __construct(
        #[Autowire(param: 'kernel.environment')]
        private string $environment,
        #[Autowire('%env(default::LIVELMS_UPDATE_DEVELOPMENT_TOOLS)%')]
        private ?string $developmentUpdateTools = null,
        #[Autowire('%env(default::LIVELMS_UPDATE_MANIFEST_URL)%')]
        private ?string $officialManifestSource = null,
    ) {}

    public function getDefaultManifestSource(): ?string
    {
        return $this->getOfficialManifestSource();
    }

    public function getOfficialManifestSource(): ?string
    {
        return $this->normalizeOptionalString($this->officialManifestSource);
    }

    public function getOfficialManifestOrigin(): string
    {
        $source = $this->getOfficialManifestSource();
        if (null === $source) {
            return '';
        }

        $parts = parse_url($source);
        if (!\is_array($parts)) {
            return '';
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ('https' !== $scheme || '' === $host) {
            return '';
        }

        $port = isset($parts['port']) ? ':'.(string) $parts['port'] : '';

        return $scheme.'://'.$host.$port;
    }

    public function isAllowedOfficialManifestUrl(string $source): bool
    {
        return $this->isAllowedOfficialUpdateUrl($source);
    }

    /**
     * Only HTTPS URLs beneath the configured LiveLMS update directory are accepted.
     * This prevents a signed manifest from redirecting the updater to an unrelated host/path.
     */
    public function isAllowedOfficialUpdateUrl(string $source): bool
    {
        $configured = $this->getOfficialManifestSource();
        if (null === $configured) {
            return false;
        }

        $sourceParts = parse_url(trim($source));
        $officialParts = parse_url($configured);
        if (!\is_array($sourceParts) || !\is_array($officialParts)) {
            return false;
        }
        if (isset($sourceParts['user']) || isset($sourceParts['pass'])) {
            return false;
        }

        $sourceScheme = strtolower((string) ($sourceParts['scheme'] ?? ''));
        $officialScheme = strtolower((string) ($officialParts['scheme'] ?? ''));
        $sourceHost = strtolower((string) ($sourceParts['host'] ?? ''));
        $officialHost = strtolower((string) ($officialParts['host'] ?? ''));
        if ('https' !== $sourceScheme || $sourceScheme !== $officialScheme || $sourceHost !== $officialHost) {
            return false;
        }

        $sourcePort = $sourceParts['port'] ?? 443;
        $officialPort = $officialParts['port'] ?? 443;
        if ($sourcePort !== $officialPort) {
            return false;
        }

        $officialPath = rtrim(str_replace('\\', '/', \dirname((string) ($officialParts['path'] ?? '/'))), '/');
        $sourcePath = (string) ($sourceParts['path'] ?? '');

        return '' !== $officialPath
            && ($sourcePath === $officialPath || str_starts_with($sourcePath, $officialPath.'/'));
    }

    public function getLocalTestManifestSource(): ?string
    {
        return $this->allowsDevelopmentUpdateTools() ? self::LOCAL_TEST_MANIFEST_SOURCE : null;
    }

    public function getLocalTestPackagePath(): ?string
    {
        return $this->allowsDevelopmentUpdateTools() ? self::LOCAL_TEST_PACKAGE_PATH : null;
    }

    public function allowsDevelopmentUpdateTools(): bool
    {
        return $this->readBoolean($this->developmentUpdateTools);
    }

    public function allowsLocalPaths(): bool
    {
        return $this->allowsDevelopmentUpdateTools();
    }

    public function allowsSkipSignature(): bool
    {
        return $this->allowsDevelopmentUpdateTools();
    }

    public function isProduction(): bool
    {
        return 'prod' === $this->environment;
    }

    public function getDebugSlowCopyMilliseconds(): int
    {
        return $this->allowsDevelopmentUpdateTools() ? min(max(self::DEBUG_SLOW_COPY_MS, 0), 5000) : 0;
    }

    public function allowsUiPostApplyCommands(): bool
    {
        return true;
    }

    public function getCommandTimeoutSeconds(): int
    {
        return min(max(self::COMMAND_TIMEOUT_SECONDS, 60), 7200);
    }

    private function readBoolean(?string $value): bool
    {
        return \in_array(strtolower((string) $this->normalizeOptionalString($value)), ['1', 'true', 'yes', 'on'], true);
    }

    private function normalizeOptionalString(?string $value): ?string
    {
        if (null === $value) {
            return null;
        }

        $value = trim($value);

        return '' !== $value ? $value : null;
    }
}
