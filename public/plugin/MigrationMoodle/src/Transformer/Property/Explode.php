<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Interfaces\TransformPropertyInterface;

/**
 * Class Explode.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class Explode implements TransformPropertyInterface
{
    public const SEPARATOR = '@mm@';

    /**
     * @return mixed
     */
    public function transform(array $data)
    {
        $value = current($data);

        return explode(self::SEPARATOR, $value);
    }
}
