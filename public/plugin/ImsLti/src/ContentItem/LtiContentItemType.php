<?php
/* For licensing terms, see /license.txt */

use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\LtiBundle\Entity\ExternalTool;

/**
 * Class LtiContentItemType.
 */
abstract class LtiContentItemType
{
    /**
     * LtiContentItemType constructor.
     *
     * @throws Exception
     */
    public function __construct(stdClass $itemData)
    {
        $this->validateItemData($itemData);
    }

    abstract public function save(ExternalTool $baseTool, Course $course);

    /**
     * @throws Exception
     */
    abstract protected function validateItemData(stdClass $itemData);
}
