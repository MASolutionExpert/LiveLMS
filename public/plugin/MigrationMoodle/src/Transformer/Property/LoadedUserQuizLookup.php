<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\UsersQuizzesAttemptsTask;

/**
 * Class LoadedUserQuizLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedUserQuizLookup extends LoadedKeyLookup
{
    /**
     * LoadedUserQuizLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = UsersQuizzesAttemptsTask::class;
    }
}
