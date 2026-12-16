<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Interfaces\TransformPropertyInterface;

/**
 * Class Percentage.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class Percentage implements TransformPropertyInterface
{
    /**
     * @return float|int
     */
    public function transform(array $data)
    {
        list($a, $b) = array_values($data);

        if (empty($b)) {
            return 0;
        }

        return $a / $b * 100;
    }
}
