<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Interfaces\TransformPropertyInterface;

/**
 * Class CourseCode.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class CourseCode implements TransformPropertyInterface
{
    /**
     * @throws \Exception
     *
     * @return mixed
     */
    public function transform(array $data)
    {
        $name = current($data);

        if (empty($name)) {
            throw new \Exception('The name for the course category is empty.');
        }

        return \CourseManager::generate_course_code($name);
    }
}
