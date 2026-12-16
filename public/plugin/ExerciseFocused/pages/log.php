<?php

/* For licensing terms, see /license.txt */

use LiveLMS\CoreBundle\Framework\Container;
use LiveLMS\PluginBundle\ExerciseFocused\Controller\LogController;
use LiveLMS\PluginBundle\ExerciseFocused\Entity\Log;
use LiveLMS\PluginBundle\ExerciseFocused\Repository\LogRepository;

require_once __DIR__.'/../../../main/inc/global.inc.php';

api_protect_course_script(true);

$em = Database::getManager();
/** @var LogRepository $logRepository */
$logRepository = $em->getRepository(Log::class);

$logController = new LogController(
    ExerciseFocusedPlugin::create(),
    Container::getRequest(),
    $em,
    $logRepository
);

$response = $logController();
$response->send();
