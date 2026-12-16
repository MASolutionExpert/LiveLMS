<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Interfaces\TransformPropertyInterface;

/**
 * Class Copy.
 */
class Copy implements TransformPropertyInterface
{
    /**
     * @return array
     */
    public function transform(array $data)
    {
        $values = array_values($data);

        return current($values);
    }
}
