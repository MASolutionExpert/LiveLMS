<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Task;

use LiveLMS\PluginBundle\MigrationMoodle\Extractor\LoadedCoursesFilterExtractor;
use LiveLMS\PluginBundle\MigrationMoodle\Loader\LessonAnswersMatchingLoader;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\BaseTransformer;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property\LessonAnswersMatchingScore;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property\LoadedCourseLookup;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property\LoadedLessonPageQuizLookup;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property\LoadedLessonPageQuizQuestionLookup;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property\ReplaceFilePaths;

/**
 * Class LessonAnswersMatchingTask.
 *
 * Task to convert Matching answers from a lesson page in quiz answers for livelms.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Task
 */
class LessonAnswersMatchingTask extends BaseTask
{
    /**
     * @return array
     */
    public function getExtractConfiguration()
    {
        return [
            'class' => LoadedCoursesFilterExtractor::class,
            'query' => "SELECT la.id, la.pageid, la.answer, la.response, la.lessonid, l.course
                FROM mdl_lesson_answers la
                INNER JOIN mdl_lesson_pages lp ON (la.pageid = lp.id AND la.lessonid = lp.lessonid)
                INNER JOIN mdl_lesson l ON (lp.lessonid = l.id AND la.lessonid = l.id)
                WHERE lp.qtype = 5
                    AND (la.response IS NOT NULL OR la.response != '')
                ORDER BY lp.id",
        ];
    }

    /**
     * @return array
     */
    public function getTransformConfiguration()
    {
        return [
            'class' => BaseTransformer::class,
            'map' => [
                'c_id' => [
                    'class' => LoadedCourseLookup::class,
                    'properties' => ['course'],
                ],
                'quiz_id' => [
                    'class' => LoadedLessonPageQuizLookup::class,
                    'properties' => ['pageid'],
                ],
                'question_id' => [
                    'class' => LoadedLessonPageQuizQuestionLookup::class,
                    'properties' => ['pageid'],
                ],
                'score' => [
                    'class' => LessonAnswersMatchingScore::class,
                    'properties' => ['pageid', 'lessonid', 'course'],
                ],
                'answer' => [
                    'class' => ReplaceFilePaths::class,
                    'properties' => ['answer', 'course'],
                ],
                'feedback' => 'response',
            ],
        ];
    }

    /**
     * @return array
     */
    public function getLoadConfiguration()
    {
        return [
            'class' => LessonAnswersMatchingLoader::class,
        ];
    }
}
