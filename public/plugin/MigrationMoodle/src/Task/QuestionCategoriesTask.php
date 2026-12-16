<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Task;

use LiveLMS\PluginBundle\MigrationMoodle\Extractor\BaseExtractor;
use LiveLMS\PluginBundle\MigrationMoodle\Loader\QuestionCategoriesLoader;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\BaseTransformer;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property\LoadedCourseFromQuestionCategoryLookup;

/**
 * Class QuestionCategoriesTask.
 *
 * Task for create categories for LiveLMS quiz questions coming from a Moodle questions categories.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Task
 */
class QuestionCategoriesTask extends BaseTask
{
    /**
     * @return array
     */
    public function getExtractConfiguration()
    {
        return [
            'class' => BaseExtractor::class,
            'query' => "SELECT qc.id, qc.name, qc.info, c.contextlevel, c.instanceid
                FROM mdl_question_categories qc
                INNER JOIN mdl_context c ON qc.contextid = c.id
                WHERE c.contextlevel IN (50, 70)
                    AND qc.parent != 0",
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
                    'class' => LoadedCourseFromQuestionCategoryLookup::class,
                    'properties' => ['contextlevel', 'instanceid'],
                ],
                'name' => 'name',
                'description' => 'info',
            ],
        ];
    }

    /**
     * @return array
     */
    public function getLoadConfiguration()
    {
        return [
            'class' => QuestionCategoriesLoader::class,
        ];
    }
}
