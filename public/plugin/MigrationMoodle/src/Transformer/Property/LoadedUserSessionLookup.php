<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\UserSessionsTask;

/**
 * Class LoadedUserSessionLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedUserSessionLookup extends LoadedKeyLookup
{
    /**
     * LoadedUserSessionLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = UserSessionsTask::class;
    }
}
