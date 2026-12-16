<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Extractor;

use LiveLMS\PluginBundle\MigrationMoodle\Task\CoursesTask;

/**
 * Class LoadedCoursesFilterExtractor.
 *
 * Extractor for course already extracted and loaded.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Extractor
 */
class LoadedCoursesFilterExtractor extends FilterExtractor
{
    /**
     * LoadedCoursesFilterExtractor constructor.
     */
    public function __construct(array $configuration)
    {
        parent::__construct($configuration);

        $this->calledClass = CoursesTask::class;
    }

    /**
     * @return bool
     */
    public function filter(array $sourceData)
    {
        $courseId = $sourceData['id'];

        if (isset($sourceData['course'])) {
            $courseId = $sourceData['course'];
        }

        return !$this->existsExtracted($courseId);
    }
}
