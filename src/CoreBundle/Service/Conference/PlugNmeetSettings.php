<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Conference;

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

use const JSON_THROW_ON_ERROR;
use const SODIUM_CRYPTO_SECRETBOX_MACBYTES;
use const SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;

final readonly class PlugNmeetSettings
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/private/%kernel.environment%/plugnmeet.enc')]
        private string $path,
        #[Autowire('%env(default::PLUGNMEET_CONFIG_KEY)%')]
        private ?string $masterKey,
        #[Autowire('%env(default::PLUGNMEET_ALLOWED_ORIGINS)%')]
        private ?string $allowed,
    ) {}

    public function origins(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->allowed ?? '')), static fn (string $url): bool => 1 === preg_match('~\Ahttps://[a-z0-9.-]+(?::[0-9]{1,5})?\z~i', $url)));
    }

    public function writable(): bool
    {
        return [] !== $this->origins() && 32 === \strlen((string) base64_decode($this->masterKey ?? '', true));
    }

    public function save(string $origin, string $key, string $secret, bool $enabled, bool $whiteboard, bool $screen): void
    {
        if (!$this->writable() || !\in_array($origin, $this->origins(), true) || '' === trim($key) || preg_match('/[\r\n]/', $key) || \strlen($secret) < 32) {
            throw new InvalidArgumentException('Invalid provider settings.');
        }
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $data = json_encode(compact('origin', 'key', 'secret', 'enabled', 'whiteboard', 'screen'), JSON_THROW_ON_ERROR);
        $fs = new Filesystem();
        $fs->mkdir(\dirname($this->path), 0700);
        $fs->dumpFile($this->path, $nonce.sodium_crypto_secretbox($data, $nonce, base64_decode($this->masterKey, true)));
        $fs->chmod($this->path, 0600);
    }

    public function read(): ?array
    {
        if (!is_file($this->path)) {
            return null;
        }
        $raw = file_get_contents($this->path);
        $size = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        if (!$this->writable() || false === $raw || \strlen($raw) < $size + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            return ['enabled' => false];
        }
        $data = sodium_crypto_secretbox_open(substr($raw, $size), substr($raw, 0, $size), base64_decode($this->masterKey, true));
        if (false === $data) {
            return ['enabled' => false];
        }
        $config = json_decode($data, true, 512, JSON_THROW_ON_ERROR);

        return \in_array($config['origin'], $this->origins(), true) ? $config : ['enabled' => false];
    }
}
