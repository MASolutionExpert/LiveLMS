<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller;

use LiveLMS\CoreBundle\Helpers\ThemeHelper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PwaController extends AbstractController
{
    #[Route('/manifest.json', name: 'pwa_manifest')]
    public function manifest(ThemeHelper $themeHelper): Response
    {
        $theme = $themeHelper->getVisualTheme();

        $icon192 = $themeHelper->getThemeAssetUrl('images/pwa-icons/icon-192.png');
        $icon512 = $themeHelper->getThemeAssetUrl('images/pwa-icons/icon-512.png');

        $icons = [];

        if (!empty($icon192)) {
            $icons[] = [
                'src' => $icon192,
                'sizes' => '192x192',
                'type' => 'image/png',
            ];
        }

        if (!empty($icon512)) {
            $icons[] = [
                'src' => $icon512,
                'sizes' => '512x512',
                'type' => 'image/png',
            ];
        }

        $data = [
            'name' => 'LiveLMS LMS',
            'short_name' => 'LiveLMS',
            'start_url' => '/',
            'display' => 'standalone',
            'theme_color' => '#1b4fa0',
            'background_color' => '#ffffff',
            'orientation' => 'portrait-primary',
            'icons' => $icons,
        ];

        return $this->json($data);
    }
}
