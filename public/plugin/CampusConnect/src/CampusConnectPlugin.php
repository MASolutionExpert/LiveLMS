<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);
use LiveLMS\PluginBundle\CampusConnect\AssignmentStore;
use LiveLMS\PluginBundle\CampusConnect\RemoteEnrolment;

class CampusConnectPlugin extends Plugin
{
    protected function __construct()
    {
        parent::__construct('0.1.0', 'LiveLMS', []);
        $this->isAdminPlugin = true;
    }

    public function install(): void
    {
        require_once __DIR__.'/AssignmentStore.php';

        require_once __DIR__.'/RemoteEnrolment.php';

        $db = Database::getManager()->getConnection();
        (new AssignmentStore($db))->install();
        (new RemoteEnrolment($db))->install();
    }

    public static function create(): self
    {
        static $instance = null;

        return $instance ??= new self();
    }
}
