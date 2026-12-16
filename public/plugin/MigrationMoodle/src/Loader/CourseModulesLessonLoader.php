<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Loader;

use LiveLMS\PluginBundle\MigrationMoodle\Interfaces\LoaderInterface;
use LiveLMS\PluginBundle\MigrationMoodle\Traits\LearnPathTrait;

/**
 * Class CourseModulesLessonLoader.
 *
 * Loader for create and LiveLMS learning path section coming from a Moodle course module.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Loader
 */
class CourseModulesLessonLoader implements LoaderInterface
{
    use LearnPathTrait;

    /**
     * Load the data and return the ID inserted.
     *
     * @return int
     */
    public function load(array $incomingData)
    {
        $lpId = (int) $incomingData['lp_id'];
        $lp = $this->getLearnPath($lpId, api_get_course_info($incomingData['c_code']));
        $itemId = $lp->add_item(
            $this->getRootItem($lpId),
            0,
            'dir',
            0,
            $incomingData['title'],
            ''
        );

        return $itemId;
    }
}
