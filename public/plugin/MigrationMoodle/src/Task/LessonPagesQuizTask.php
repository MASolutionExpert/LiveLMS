<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Task;

use LiveLMS\PluginBundle\MigrationMoodle\Extractor\LoadedCoursesFilterExtractor;
use LiveLMS\PluginBundle\MigrationMoodle\Loader\LessonQuestionPagesQuizLoader;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\BaseTransformer;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property\LoadedCourseLookup;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property\LoadedLessonPageLookup;

/**
 * Class LessonPagesQuizTask.
 *
 * Task to convert the question pages from a moodle lesson in one chamilo quiz with one question.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Task
 */
class LessonPagesQuizTask extends BaseTask
{
    /**
     * @return array
     */
    public function getExtractConfiguration()
    {
        return [
            'class' => LoadedCoursesFilterExtractor::class,
            'query' => 'SELECT lp.id, l.course, lp.title
                FROM mdl_lesson_pages lp
                INNER JOIN mdl_lesson l ON lp.lessonid = l.id
                WHERE lp.qtype IN (1, 2, 3, 5, 8, 10)',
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
                'item_id' => [
                    'class' => LoadedLessonPageLookup::class,
                    'properties' => ['id'],
                ],
                'item_title' => 'title',
            ],
        ];
    }

    /**
     * @return array
     */
    public function getLoadConfiguration()
    {
        return [
            'class' => LessonQuestionPagesQuizLoader::class,
        ];
    }
}
