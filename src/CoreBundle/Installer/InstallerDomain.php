<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Installer;

use Symfony\Component\Filesystem\Filesystem;

use const CURLINFO_RESPONSE_CODE;
use const CURLOPT_FOLLOWLOCATION;
use const CURLOPT_PROXY;
use const CURLOPT_RESOLVE;
use const CURLOPT_RETURNTRANSFER;
use const CURLOPT_SSL_VERIFYHOST;
use const CURLOPT_SSL_VERIFYPEER;
use const CURLOPT_TIMEOUT;
use const DNS_A;
use const DNS_AAAA;
use const DNS_CNAME;
use const FILTER_FLAG_GLOBAL_RANGE;
use const FILTER_FLAG_IPV4;
use const FILTER_VALIDATE_IP;
use const LOCK_EX;
use const LOCK_NB;

final class InstallerDomain
{
    public const CONFIG = '/etc/livelms/installer-domain.json';
    public const STATE = '/var/lib/livelms-domain';

    public static function normalize(string $value): ?string
    {
        $host = strtolower(trim($value));
        if (\strlen($host) > 253 || !preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/', $host)
            || preg_match('/\.(?:test|invalid|localhost|local|internal|example|onion)\z/', $host)) {
            return null;
        }

        return $host;
    }

    public static function configuration(): array
    {
        if ('1' !== getenv('LIVELMS_MANAGED_HTTPS') || !is_readable(self::CONFIG)) {
            return [];
        }
        $cfg = json_decode((string) file_get_contents(self::CONFIG), true);

        return \is_array($cfg) && \is_string($cfg['domain'] ?? null) && \is_string($cfg['ip'] ?? null)
            && filter_var($cfg['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) ? $cfg : [];
    }

    public static function authorized(string $host, array $cfg): bool
    {
        return '' !== $host && self::normalize($host) === $host && $host === ($cfg['domain'] ?? null);
    }

    public static function matchesDns(string $expected, array $answers): bool
    {
        $found = false;
        foreach ($answers as $record) {
            if ('AAAA' === ($record['type'] ?? '') || 'CNAME' === ($record['type'] ?? '')) {
                return false;
            }
            if ('A' === ($record['type'] ?? '')) {
                if (($record['ip'] ?? null) !== $expected) {
                    return false;
                }
                $found = true;
            }
        }

        return $found;
    }

    public static function state(string $name, array $cfg): ?string
    {
        $path = self::STATE.'/'.$name;
        $host = is_readable($path) ? trim((string) file_get_contents($path)) : '';

        return self::authorized($host, $cfg) ? $host : null;
    }

    public static function proxied(array $server, string $domain): bool
    {
        return '127.0.0.1' === ($server['REMOTE_ADDR'] ?? null) && 'https' === ($server['HTTP_X_FORWARDED_PROTO'] ?? null)
            && $domain === ($server['HTTP_HOST'] ?? null);
    }

    public static function activate(string $input): string
    {
        $cfg = self::configuration();
        $domain = self::normalize($input);
        if (!$domain) {
            return 'invalid';
        }
        if (!self::authorized($domain, $cfg)) {
            return 'unapproved';
        }
        if (!is_writable(self::STATE)) {
            return 'unavailable';
        }
        $lock = fopen(self::STATE.'/lock', 'c+');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            return 'busy';
        }

        try {
            $last = self::STATE.'/attempt';
            clearstatcache(true, $last);
            if (is_file($last) && filemtime($last) > time() - 30) {
                return 'busy';
            }
            touch($last);
            if (!self::matchesDns($cfg['ip'], @dns_get_record($domain, DNS_A | DNS_AAAA | DNS_CNAME) ?: [])) {
                return 'dns';
            }
            $fs = new Filesystem();
            $fs->dumpFile(self::STATE.'/requested', $domain);
            // Contact only the local Caddy listener. Require its public certificate and this installation's response.
            $curl = curl_init('https://'.$domain.'/main/install/domain-status.php');
            curl_setopt_array($curl, [
                CURLOPT_RESOLVE => [$domain.':443:127.0.0.1'],
                CURLOPT_PROXY => '',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => 45,
            ]);
            $body = curl_exec($curl);
            if (200 !== curl_getinfo($curl, CURLINFO_RESPONSE_CODE) || 'livelms-https:'.$domain !== $body) {
                return 'pending';
            }
            $fs->dumpFile(self::STATE.'/ready', $domain);

            return 'ready';
        } finally {
            fclose($lock);
        }
    }
}
