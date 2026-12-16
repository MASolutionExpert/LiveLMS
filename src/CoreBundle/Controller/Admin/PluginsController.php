<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Controller\Admin;

use AppPlugin;
use LiveLMS\CoreBundle\Controller\BaseController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/plugins')]
class PluginsController extends BaseController
{
    #[IsGranted('ROLE_ADMIN')]
    #[Route('/', name: 'livelms_core_plugins_index', methods: ['GET', 'POST'])]
    public function index(): Response
    {
        $appPlugin = new AppPlugin();
        $installedPlugins = $appPlugin->getInstalledPlugins();

        return $this->render(
            '@LiveLMSCore/Admin/Settings/plugins.html.twig',
            [
                'plugins' => $installedPlugins,
            ]
        );
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/add', name: 'livelms_core_plugins_add', methods: ['GET', 'POST'])]
    public function pluginsAdd(): Response
    {
        $appPlugin = new AppPlugin();
        $allPlugins = $appPlugin->read_plugins_from_path();
        $allPluginsList = [];
        foreach ($allPlugins as $pluginName) {
            /*$file = api_get_path(SYS_PLUGIN_PATH).$pluginName.'/plugin.php';
             * if (is_file($file)) {
             * $pluginInfo = require $file;
             * var_dump($pluginInfo);exit;
             * $allPluginsList[] = $pluginInfo;
             * }*/
        }

        $installedPlugins = $appPlugin->getInstalledPlugins();

        return $this->render(
            '@LiveLMSCore/Admin/Settings/pluginsAdd.html.twig',
            [
                'plugins' => $allPluginsList,
                'installed_plugins' => $installedPlugins,
            ]
        );
    }
}
