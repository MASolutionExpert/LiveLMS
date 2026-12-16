<?php
/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property;

use LiveLMS\CoreBundle\Entity\CourseCategory;
use LiveLMS\PluginBundle\MigrationMoodle\Task\CourseCategoriesTask;

/**
 * Class CourseCategoryParentLookup.
 *
 * @package LiveLMS\PluginBundle\MigrationMoodle\Transformer\Property
 */
class CourseCategoryLookup extends LoadedKeyLookup
{
    /**
     * CourseCategoryParentLookup constructor.
     */
    public function __construct()
    {
        $this->calledClass = CourseCategoriesTask::class;
    }

    /**
     * @throws \Exception
     *
     * @return string|null
     */
    public function transform(array $data)
    {
        $categoryId = parent::transform($data);

        $category = \Database::getManager()->find(CourseCategory::class, $categoryId);

        if (empty($category)) {
            return null;
        }

        return $category->getCode();
    }
}
