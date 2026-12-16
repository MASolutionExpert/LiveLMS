<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Task;

/**
 * Class UserQuestionAttemptsTruefalseTask.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Task
 */
class UserQuestionAttemptsTruefalseTask extends UserQuestionAttemptsTask
{
    /**
     * {@inheritdoc}
     */
    public function getExtractConfiguration()
    {
        $this->questionType = 'truefalse';

        return parent::getExtractConfiguration();
    }
}
