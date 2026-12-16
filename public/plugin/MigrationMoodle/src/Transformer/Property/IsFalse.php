<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Interfaces\TransformPropertyInterface;

/**
 * Class IsFalse.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class IsFalse implements TransformPropertyInterface
{
    /**
     * @return bool
     */
    public function transform(array $data)
    {
        return false;
    }
}
