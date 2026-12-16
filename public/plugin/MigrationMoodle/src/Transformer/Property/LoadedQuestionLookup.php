<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Task\QuestionsTask;

/**
 * Class LoadedQuestionLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class LoadedQuestionLookup extends LoadedKeyLookup
{
    /**
     * LoadedQuestionLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = QuestionsTask::class;
    }
}
