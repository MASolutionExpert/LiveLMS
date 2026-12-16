<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\QuizzesTask;

/**
 * Class LoadedQuizLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedQuizLookup extends LoadedKeyLookup
{
    /**
     * LoadedQuizLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = QuizzesTask::class;
    }
}
