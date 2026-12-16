<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\LessonPagesTask;

/**
 * Class LoadedLessonPageLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedLessonPageLookup extends LoadedKeyLookup
{
    /**
     * LoadedLessonPageLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = LessonPagesTask::class;
    }
}
