<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Installer;

use Exception;
use InvalidArgumentException;
use RuntimeException;

use const LOCK_EX;

final class InstallerEnvironment
{
    private const DATABASE_OVERRIDE = '/^DATABASE_(?:HOST|PORT|NAME|USER|PASSWORD|SERVER_VERSION)=.*(?:\r?\n|$)/m';

    public function checks(string $root): array
    {
        $root = rtrim($root, '/').'/';
        $checks = [];
        foreach (['var/cache', 'var/log', 'var/upload', '.env'] as $path) {
            $target = $root.$path;
            $exists = '.env' === $path ? is_file($target) : is_dir($target) && is_executable($target);
            $checks[] = ['item' => $target, 'status' => $exists && is_readable($target) && is_writable($target)];
        }

        foreach (['authentication', 'settings_overrides', 'plugin'] as $name) {
            $file = $root.'config/'.$name.'.yaml';
            if (!is_file($file) || !is_readable($file)) {
                $checks[] = ['item' => $file, 'status' => false];
            }
        }

        $local = $root.'.env.local';
        if (is_file($local)) {
            $contents = is_readable($local) ? file_get_contents($local) : false;
            if (false === $contents || (preg_match(self::DATABASE_OVERRIDE, $contents) && !is_writable($local))) {
                $checks[] = ['item' => $local, 'status' => false];
            }
        }

        $jwt = $root.'config/jwt';
        if (!is_readable($jwt.'/private.pem') || !is_readable($jwt.'/public.pem')) {
            $checks[] = ['item' => $jwt, 'status' => is_dir($jwt) && is_writable($jwt) && is_executable($jwt)];
        }

        foreach ($checks as $index => $check) {
            if (!$check['status']) {
                $path = $check['item'];
                $checks[$index]['reason'] = match (true) {
                    !file_exists($path) => 'Missing path',
                    !is_readable($path) => 'Read access required',
                    is_dir($path) && !is_executable($path) => 'Directory traversal required',
                    !is_writable($path) => 'Write access required',
                    default => 'Missing or inaccessible',
                };
            }
        }

        return $checks;
    }

    /**
     * A non-debug kernel trusts its generated container even across deployments.
     * Retire only the standard production cache after checking the empty target.
     */
    public function retireProductionCache(string $root): void
    {
        $base = rtrim($root, '/').'/var/cache';
        $cache = $base.'/prod';
        if (is_link($cache) || (file_exists($cache) && !is_dir($cache))) {
            throw new RuntimeException('Unexpected production cache path.');
        }
        if (!is_dir($cache)) {
            return;
        }

        $archive = $base.'/.before-install-'.bin2hex(random_bytes(12));
        if (!mkdir($archive, 0700) || !rename($cache, $archive.'/prod')) {
            throw new RuntimeException('Cannot move the previous production cache.');
        }
        if (\function_exists('opcache_invalidate')) {
            opcache_invalidate($cache.'/LiveLMS_KernelProdContainer.php', true);
        }
    }

    public function escapeValue(mixed $value): string
    {
        $value = (string) $value;

        if (str_contains($value, "\n") || str_contains($value, "\r")) {
            throw new InvalidArgumentException('Installer .env values cannot contain line breaks.');
        }

        // .env.dist wraps values in single quotes, and Dotenv has no backslash
        // escape inside them. Emit the POSIX '\'' idiom so a quote cannot end the
        // value and let a trailing $(...) run as a shell command.
        // Example: x'$(id) -> x'\''$(id) -> KEY='x'\''$(id)' (literal, not executed).
        return str_replace("'", "'\\''", $value);
    }

    public function clearDatabaseOverrides(string $envFile): void
    {
        $localFile = \dirname($envFile).'/.env.local';
        if (!is_file($localFile)) {
            return;
        }

        $contents = file_get_contents($localFile);
        if (false === $contents) {
            throw new RuntimeException('Could not read '.$localFile.' to synchronize installer database settings.');
        }

        $original = $contents;
        $contents = preg_replace(self::DATABASE_OVERRIDE, '', $contents);
        if ($original !== $contents && (null === $contents || \strlen($contents) !== file_put_contents($localFile, $contents, LOCK_EX))) {
            throw new RuntimeException('Could not update '.$localFile.' to synchronize installer database settings.');
        }
    }

    public function writeFromTemplate(string $distFile, string $envFile, array $params): void
    {
        $requirements = [
            'DATABASE_HOST',
            'DATABASE_PORT',
            'DATABASE_NAME',
            'DATABASE_USER',
            'DATABASE_PASSWORD',
            'APP_INSTALLED',
            'APP_ENCRYPT_METHOD',
            'APP_SECRET',
            'DB_MANAGER_ENABLED',
            'SOFTWARE_NAME',
            'SOFTWARE_URL',
            'DENY_DELETE_USERS',
            'HOSTING_TOTAL_SIZE_LIMIT',
            'THEME_FALLBACK',
            'PACKAGER',
            'DEFAULT_TEMPLATE',
            'ADMIN_LIVELMS_ANNOUNCEMENTS_DISABLE',
        ];

        foreach ($requirements as $requirement) {
            if (!isset($params['{{'.$requirement.'}}'])) {
                throw new Exception("The parameter $requirement is needed in order to edit the .env file");
            }
        }

        $escapedParams = [];
        foreach ($params as $key => $value) {
            $escapedParams[$key] = $this->escapeValue($value);
        }

        $contents = file_get_contents($distFile);
        if (false === $contents || '' === $contents) {
            throw new RuntimeException('Missing installer environment template.');
        }
        preg_match_all('/\{\{[A-Z0-9_]+\}\}/', $contents, $matches);
        if (array_diff($matches[0], array_keys($escapedParams))) {
            throw new InvalidArgumentException('Incomplete installer template parameters.');
        }

        // Substitute only tokens from the template, never tokens inside a supplied value.
        $contents = strtr($contents, $escapedParams);
        if (\strlen($contents) !== file_put_contents($envFile, $contents, LOCK_EX)) {
            throw new RuntimeException('Could not write installer environment.');
        }
        error_log("File env saved here: $envFile");
    }

    public function pinServerVersion(string $envFile, string $version): void
    {
        if (!preg_match('/^[0-9]+(?:\.[0-9]+)*$/D', $version)) {
            throw new InvalidArgumentException('Invalid PostgreSQL version.');
        }
        $line = "DATABASE_SERVER_VERSION='".$this->escapeValue($version)."'";

        $contents = file_get_contents($envFile);
        if (false === $contents) {
            throw new Exception("Could not read $envFile to pin DATABASE_SERVER_VERSION");
        }

        if (!preg_match('/^(DATABASE_SERVER_VERSION|DATABASE_PASSWORD)=/m', $contents)) {
            throw new RuntimeException('Missing database section in installer environment.');
        }

        if (preg_match('/^DATABASE_SERVER_VERSION=.*$/m', $contents)) {
            $contents = preg_replace('/^DATABASE_SERVER_VERSION=.*$/m', $line, $contents);
        } else {
            $contents = preg_replace('/^(DATABASE_PASSWORD=.*)$/m', "$1\n".$line, $contents, 1);
        }

        if (\strlen($contents) !== file_put_contents($envFile, $contents, LOCK_EX)) {
            throw new RuntimeException('Could not write installer environment.');
        }
        error_log("Pinned DATABASE_SERVER_VERSION=$version in $envFile");
    }
}
