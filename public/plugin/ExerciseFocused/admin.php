<?php

/* For licensing terms, see /license.txt */

use LiveLMS\CoreBundle\Framework\Container;
use LiveLMS\PluginBundle\ExerciseFocused\Controller\AdminController;
use LiveLMS\PluginBundle\ExerciseFocused\Entity\Log;
use LiveLMS\PluginBundle\ExerciseFocused\Repository\LogRepository;

$cidReset = true;

require_once __DIR__.'/../../main/inc/global.inc.php';

api_protect_admin_script();

$em = Database::getManager();
/** @var LogRepository $logRepository */
$logRepository = $em->getRepository(Log::class);

$reportingController = new AdminController(
    ExerciseFocusedPlugin::create(),
    Container::getRequest(),
    $em,
    $logRepository
);

$response = $reportingController();
$response->send();
