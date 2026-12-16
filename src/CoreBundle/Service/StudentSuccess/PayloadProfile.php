<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\StudentSuccess;

enum PayloadProfile: string
{
    case Teacher = 'teacher';
    case Learner = 'learner';
}
