<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\CoursesTask;

/**
 * Class LoadedCourseLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedCourseLookup extends LoadedKeyLookup
{
    /**
     * LoadedCourseLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = CoursesTask::class;
    }
}
