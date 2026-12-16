<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Interfaces\TransformPropertyInterface;

/**
 * Class UserActive.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class UserActive implements TransformPropertyInterface
{
    /**
     * @return bool
     */
    public function transform(array $data)
    {
        $isDeleted = (bool) $data['deleted'];
        $isSuspended = (bool) $data['suspended'];

        if ($isDeleted || $isSuspended) {
            return false;
        }

        return true;
    }
}
