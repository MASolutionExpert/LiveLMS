<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\PluginBundle\MigrationMoodle\Interfaces\TransformPropertyInterface;

/**
 * Class CourseVisibility.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class CourseVisibility implements TransformPropertyInterface
{
    /**
     * @return int
     */
    public function transform(array $data)
    {
        $visible = (bool) current($data);

        if ($visible) {
            return Course::REGISTERED;
        }

        return Course::HIDDEN;
    }
}
