<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Extractor;

use LiveLMS\PluginBundle\MigrationMoodle\Task\UsersTask;

/**
 * Class LoadedUsersFilterExtractor.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Extractor
 */
class LoadedUsersFilterExtractor extends FilterExtractor
{
    /**
     * LoadedUsersFilterExtractor constructor.
     */
    public function __construct(array $configuration)
    {
        parent::__construct($configuration);

        $this->calledClass = UsersTask::class;
    }

    /**
     * @return bool
     */
    public function filter(array $sourceData)
    {
        $userId = $sourceData['id'];

        if (isset($sourceData['userid'])) {
            $userId = $sourceData['userid'];
        }

        return !$this->existsExtracted($userId);
    }
}
