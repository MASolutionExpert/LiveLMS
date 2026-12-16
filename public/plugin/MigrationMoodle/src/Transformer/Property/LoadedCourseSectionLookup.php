<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\CourseSectionsTask;

/**
 * Class LoadedCourseSectionLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedCourseSectionLookup extends LoadedKeyLookup
{
    /**
     * LoadedCourseSectionLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = CourseSectionsTask::class;
    }
}
