<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Extractor;

use LiveLMS\PluginBundle\MigrationMoodle\Task\CourseModulesScormTask;

/**
 * Class LoadedScormsFilterExtractor.
 *
 * Extractor for scorms already extracted and loaded.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Extractor
 */
class LoadedScormsFilterExtractor extends FilterExtractor
{
    /**
     * LoadedScormsFilterExtractor constructor.
     */
    public function __construct(array $configuration)
    {
        parent::__construct($configuration);

        $this->calledClass = CourseModulesScormTask::class;
    }

    /**
     * Filter to avoid scorms not yet migrated.
     *
     * @return bool
     */
    public function filter(array $sourceData)
    {
        $scormId = $sourceData['scorm'];

        return !$this->existsExtracted($scormId);
    }
}
