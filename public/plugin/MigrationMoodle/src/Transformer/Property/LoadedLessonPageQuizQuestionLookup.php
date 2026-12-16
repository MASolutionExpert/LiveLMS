<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\LessonPagesQuizQuestionTask;

/**
 * Class LoadedLessonPageQuizQuestionLookup.
 *
 * Lookup for the ID from a quiz question migrated.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedLessonPageQuizQuestionLookup extends LoadedKeyLookup
{
    /**
     * LoadedLessonPageQuizQuestionLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = LessonPagesQuizQuestionTask::class;
    }
}
