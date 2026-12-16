<?php

/* For licensing terms, see /license.txt */

use LiveLMS\CoreBundle\Framework\Container;
use LiveLMS\PluginBundle\ExerciseMonitoring\Controller\SnapshotController;
use LiveLMS\PluginBundle\ExerciseMonitoring\Entity\Log;
use LiveLMS\PluginBundle\ExerciseMonitoring\Repository\LogRepository;

require_once __DIR__.'/../../../main/inc/global.inc.php';

if (!api_is_allowed_to_edit()) {
    api_not_allowed(true);
}

/** @var LogRepository $logRepository */
$logRepository = Database::getManager()->getRepository(Log::class);

$snapshotController = new SnapshotController(
    ExerciseMonitoringPlugin::create(),
    Container::getRequest(),
    $logRepository,
    Container::getPluginsFileSystem(),
    Container::getAuthorizationChecker(),
);

$response = $snapshotController();
$response->send();
