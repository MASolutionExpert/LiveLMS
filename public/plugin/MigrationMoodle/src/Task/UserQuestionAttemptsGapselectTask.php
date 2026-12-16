<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Task;

/**
 * Class UserQuestionAttemptsGapselectTask.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Task
 */
class UserQuestionAttemptsGapselectTask extends UserQuestionAttemptsTask
{
    /**
     * {@inheritdoc}
     */
    public function getExtractConfiguration()
    {
        $this->questionType = 'gapselect';

        return parent::getExtractConfiguration();
    }
}
