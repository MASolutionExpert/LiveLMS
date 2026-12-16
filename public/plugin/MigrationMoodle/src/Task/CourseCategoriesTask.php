<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Task;

use LiveLMS\PluginBundle\MigrationMoodle\Extractor\BaseExtractor;
use LiveLMS\PluginBundle\MigrationMoodle\Loader\CourseCategoriesLoader;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\BaseTransformer;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property\CourseCategoryLookup;
use LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property\CourseCode;

/**
 * Class CourseCategoriesTask.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Task
 */
class CourseCategoriesTask extends BaseTask
{
    /**
     * @return array
     */
    public function getExtractConfiguration()
    {
        return [
            'class' => BaseExtractor::class,
            'query' => 'SELECT * FROM mdl_course_categories ORDER BY parent ASC, id ASC',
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
                'name' => 'name',
                'code' => [
                    'class' => CourseCode::class,
                    'properties' => ['name'],
                ],
                'description' => 'description',
                'parent_id' => [
                    'class' => CourseCategoryLookup::class,
                    'properties' => ['parent'],
                ],
            ],
        ];
    }

    /**
     * @return array
     */
    public function getLoadConfiguration()
    {
        return [
            'class' => CourseCategoriesLoader::class,
        ];
    }
}
