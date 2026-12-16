<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Task;

use LiveLMS\PluginBundle\MigrationMoodle\Extractor\LoadedCoursesFilterExtractor;
use LiveLMS\PluginBundle\MigrationMoodle\Loader\LessonAnswersMultipleAnswerLoader;

/**
 * Class LessonAnswersMultipleAnswerTask.
 *
 * Task to convert Multiple Choice answers from a Moodle lesson page in answers for Unique Answer question for LiveLMS.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Task
 */
class LessonAnswersMultipleAnswerTask extends LessonAnswersMultipleChoiceTask
{
    /**
     * @return array
     */
    public function getExtractConfiguration()
    {
        return [
            'class' => LoadedCoursesFilterExtractor::class,
            'query' => 'SELECT la.id, la.pageid, la.score, la.answer, la.response, l.course
                FROM mdl_lesson_answers la
                INNER JOIN mdl_lesson_pages lp ON (la.pageid = lp.id AND la.lessonid = lp.lessonid)
                INNER JOIN mdl_lesson l ON (lp.lessonid = l.id AND la.lessonid = l.id)
                WHERE lp.qtype = 3 AND lp.qoption = 1
                ORDER BY lp.id',
        ];
    }

    /**
     * @return array
     */
    public function getLoadConfiguration()
    {
        return [
            'class' => LessonAnswersMultipleAnswerLoader::class,
        ];
    }
}
