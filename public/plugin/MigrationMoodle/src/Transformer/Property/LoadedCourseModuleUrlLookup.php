<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\CourseModulesUrlTask;

/**
 * Class LoadedCourseModuleUrlLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedCourseModuleUrlLookup extends LoadedKeyLookup
{
    /**
     * LoadedCourseModuleUrlLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = CourseModulesUrlTask::class;
    }
}
