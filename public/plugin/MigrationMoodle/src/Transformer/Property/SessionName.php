<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\PluginBundle\MigrationMoodle\Interfaces\TransformPropertyInterface;

/**
 * Class SessionName.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class SessionName implements TransformPropertyInterface
{
    /**
     * {@inheritdoc}
     */
    public function transform(array $data)
    {
        $pieces = [
            '[',
            $data['username'],
            ']',
            ' ',
            $data['session_name'],
        ];

        return implode('', $pieces);
    }
}
