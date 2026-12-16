<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\CourseModulesScormTask;

/**
 * Class LoadedScormLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedScormLookup extends LoadedKeyLookup
{
    /**
     * LoadedScormLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = CourseModulesScormTask::class;
    }
}
