<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

abstract class AbstractCourseTool extends AbstractTool
{
    public function isCourseTool(): bool
    {
        return true;
    }
}
