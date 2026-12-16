<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CourseBundle\Controller;

use LiveLMS\CoreBundle\Controller\BaseController;
use LiveLMS\CoreBundle\Traits\ControllerTrait;
use LiveLMS\CoreBundle\Traits\CourseControllerTrait;

/**
 * Each entity controller must extend this class.
 */
abstract class ToolBaseController extends BaseController implements CourseControllerInterface
{
    use ControllerTrait;
    use CourseControllerTrait;
}
