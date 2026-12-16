<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Loader;

use LiveLMS\PluginBundle\MigrationMoodle\Interfaces\LoaderInterface;

/**
 * Class QuestionCategoriesLoader.
 *
 * Loader for create a category for LiveLMS quiz questions coming from a Moodle question category.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Loader
 */
class QuestionCategoriesLoader implements LoaderInterface
{
    /**
     * Load the data and return the ID inserted.
     *
     * @throws \Exception
     *
     * @return int
     */
    public function load(array $incomingData)
    {
        $course = api_get_course_entity($incomingData['c_id']);

        if (!$course) {
            throw new \Exception("The question category ({$incomingData['name']}) found, but it will not be migrated.");
        }

        $category = new \TestCategory();
        $category->name = $incomingData['name'];
        $category->description = $incomingData['description'];

        $id = $category->save($incomingData['c_id']);

        if (false === $id) {
            throw new \Exception("The quiz category \"{$incomingData['name']}\" already exists.");
        }

        return $id;
    }
}
