<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Installer;

use InvalidArgumentException;
use LiveLMS\CoreBundle\Installer\InstallerEnvironment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;

final class InstallerBehaviorTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once \dirname(__DIR__, 3).'/public/main/install/install.lib.php';
    }

    #[DataProvider('languages')]
    public function testLanguageNegotiation(string $header, string $expected): void
    {
        $request = new Request();
        $request->headers->set('Accept-Language', $header);
        self::assertSame($expected, detectBrowserLanguage($request));
    }

    public static function languages(): iterable
    {
        yield 'regional Persian' => ['fa-IR', 'fa_IR'];

        yield 'base Persian' => ['fa', 'fa_IR'];

        yield 'regional distinction' => ['zh-TW', 'zh_TW'];

        yield 'weighted fallback' => ['en;q=0.1,xx;q=1,fa-IR;q=0.8', 'fa_IR'];

        yield 'unsupported' => ['xx', 'en_US'];
    }

    public function testPreparedPathsAndMissingTemplateAreDistinguished(): void
    {
        $fs = new Filesystem();
        $root = sys_get_temp_dir().'/livelms-check-'.bin2hex(random_bytes(12)).'/';

        try {
            foreach (['var/cache', 'var/log', 'var/upload', 'config/jwt'] as $directory) {
                $fs->mkdir($root.$directory, 0700);
            }
            foreach (['.env', 'config/authentication.yaml', 'config/settings_overrides.yaml', 'config/plugin.yaml'] as $file) {
                $fs->touch($root.$file);
            }
            self::assertNotContains(false, array_column(installerPathChecks($root), 'status'));
            $fs->remove($root.'config/plugin.yaml');
            $checks = array_column(installerPathChecks($root), 'status', 'item');
            self::assertFalse($checks[$root.'config/plugin.yaml']);
            self::assertFileDoesNotExist($root.'config/plugin.yaml');
            self::assertTrue($checks[$root.'.env']);
        } finally {
            $fs->remove($root);
        }
    }

    public function testInstallerPreservesUnrelatedLocalSettings(): void
    {
        $fs = new Filesystem();
        $root = sys_get_temp_dir().'/livelms-local-'.bin2hex(random_bytes(12)).'/';

        try {
            $fs->mkdir($root, 0700);
            $local = $root.'.env.local';
            $expected = "# keep\nAPP_LOCALE=fa_IR\nDATABASE_EXTRA=keep\n";
            $fs->dumpFile($local, "DATABASE_PORT=5555\n".$expected.'DATABASE_NAME=example');
            clearInstallerDatabaseOverrides($root.'.env');
            self::assertSame($expected, file_get_contents($local));
            clearInstallerDatabaseOverrides($root.'.env');
            self::assertSame($expected, file_get_contents($local));
        } finally {
            $fs->remove($root);
        }
    }

    public function testTemplateSubstitutionDoesNotRewriteUserInput(): void
    {
        $fs = new Filesystem();
        $root = sys_get_temp_dir().'/livelms-env-'.bin2hex(random_bytes(12)).'/';

        try {
            $fs->mkdir($root, 0700);
            $template = \dirname(__DIR__, 3).'/.env.dist';
            preg_match_all('/\{\{[A-Z0-9_]+\}\}/', file_get_contents($template), $matches);
            $params = array_fill_keys($matches[0], 'example');
            $params['{{DATABASE_HOST}}'] = 'host-{{DATABASE_PORT}}';
            $params['{{DATABASE_PORT}}'] = '55439';
            updateEnvFile($template, $root.'.env', $params);
            self::assertStringContainsString('host-{{DATABASE_PORT}}', file_get_contents($root.'.env'));
            setEnvDatabaseServerVersion($root.'.env', '18');
            setEnvDatabaseServerVersion($root.'.env', '18');
            self::assertSame(1, substr_count(file_get_contents($root.'.env'), "DATABASE_SERVER_VERSION='18'"));
            $before = file_get_contents($root.'.env');
            unset($params['{{SCIM_TOKEN}}']);

            try {
                updateEnvFile($template, $root.'.env', $params);
                self::fail('Incomplete configuration was accepted.');
            } catch (InvalidArgumentException) {
                self::assertSame($before, file_get_contents($root.'.env'));
            }
        } finally {
            $fs->remove($root);
        }
    }

    public function testFreshInstallQuarantinesOnlyTheProductionContainer(): void
    {
        $fs = new Filesystem();
        $root = sys_get_temp_dir().'/livelms-cache-'.bin2hex(random_bytes(12));
        $cache = $root.'/var/cache';
        $environment = new InstallerEnvironment();

        try {
            $environment->retireProductionCache($root);
            self::assertDirectoryDoesNotExist($root);
            $fs->dumpFile($cache.'/prod/compiled.php', 'previous release');
            $fs->dumpFile($cache.'/test/keep', 'untouched');
            $environment->retireProductionCache($root);
            self::assertDirectoryDoesNotExist($cache.'/prod');
            self::assertSame('untouched', file_get_contents($cache.'/test/keep'));
            $archive = glob($cache.'/.before-install-*/prod/compiled.php');
            self::assertCount(1, $archive);
            self::assertSame('previous release', file_get_contents($archive[0]));
            $fs->symlink($cache.'/test', $cache.'/prod');
            $this->expectException(RuntimeException::class);
            $environment->retireProductionCache($root);
        } finally {
            $fs->remove($root);
        }
    }

    public function testMissingEnvironmentHasAnExplicitDiagnostic(): void
    {
        $root = sys_get_temp_dir().'/livelms-absent-'.bin2hex(random_bytes(12));
        $checks = array_column(installerPathChecks($root), null, 'item');
        self::assertSame('Missing path', $checks[$root.'/.env']['reason']);
        self::assertDirectoryDoesNotExist($root);
    }
}
