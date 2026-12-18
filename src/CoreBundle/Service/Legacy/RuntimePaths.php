<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Legacy;

use OnlyofficePlugin;
use PortfolioNotifier;
use Throwable;

final class RuntimePaths
{
    public function pdfDirectory(): string
    {
        return api_get_path(SYS_ARCHIVE_PATH).'mpdf/';
    }

    public function publicUrl(string $path): string
    {
        if ('' === $path || !\defined('WEB_PATH') || !\function_exists('api_get_path')) {
            return $path;
        }

        return rtrim((string) api_get_path(WEB_PATH), '/').$path;
    }

    public function courseUrl(int $course, int $session): string
    {
        return api_get_course_url($course, $session);
    }

    public function loadLearningPathHelper(): void
    {
        require_once api_get_path(SYS_CODE_PATH).'lp/LpAiHelper.php';
    }

    public function loadPortfolioNotifier(): void
    {
        if (!class_exists(PortfolioNotifier::class) && \function_exists('api_get_path') && \defined('SYS_CODE_PATH')) {
            $path = api_get_path(SYS_CODE_PATH).'inc/lib/PortfolioNotifier.php';
            if (is_file($path)) {
                require_once $path;
            }
        }
    }

    public function onlyofficeEnabled(): bool
    {
        try {
            if (!class_exists('OnlyofficePlugin')) {
                $pluginPath = api_get_path(SYS_PLUGIN_PATH).'Onlyoffice/lib/onlyofficePlugin.php';
                if (is_file($pluginPath)) {
                    require_once $pluginPath;
                }
            }

            if (!class_exists('OnlyofficePlugin')) {
                return false;
            }

            $plugin = OnlyofficePlugin::create();
            if (method_exists($plugin, 'isEnabledForCurrentAccessUrl')) {
                return (bool) $plugin->isEnabledForCurrentAccessUrl();
            }

            return 'true' === (string) $plugin->get('enable_onlyoffice_plugin');
        } catch (Throwable) {
            return false;
        }
    }
}
