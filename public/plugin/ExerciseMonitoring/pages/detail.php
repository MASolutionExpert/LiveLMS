<?php

/* For licensing terms, see /license.txt */

use LiveLMS\CoreBundle\Framework\Container;
use LiveLMS\PluginBundle\ExerciseMonitoring\Controller\DetailController;
use LiveLMS\PluginBundle\ExerciseMonitoring\Entity\Log;
use LiveLMS\PluginBundle\ExerciseMonitoring\Repository\LogRepository;

require_once __DIR__.'/../../../main/inc/global.inc.php';

if (!api_is_allowed_to_edit()) {
    api_not_allowed(true);
}

$em = Database::getManager();
/** @var LogRepository $logRepository */
$logRepository = $em->getRepository(Log::class);

$detailController = new DetailController(
    ExerciseMonitoringPlugin::create(),
    Container::getRequest(),
    $em,
    $logRepository,
    Container::getAuthorizationChecker()
);

$response = $detailController();
$response->send();
