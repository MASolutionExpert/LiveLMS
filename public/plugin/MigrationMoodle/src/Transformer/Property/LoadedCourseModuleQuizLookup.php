<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\CourseModulesQuizTask;

/**
 * Class LoadedCourseModuleQuizLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedCourseModuleQuizLookup extends LoadedKeyLookup
{
    /**
     * LoadedCourseModuleQuizLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = CourseModulesQuizTask::class;
    }
}
