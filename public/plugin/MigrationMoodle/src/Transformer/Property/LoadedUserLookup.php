<?php

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\UsersTask;

/**
 * Class LoadedUserLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedUserLookup extends LoadedKeyLookup
{
    /**
     * LoadedUserLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = UsersTask::class;
    }
}
