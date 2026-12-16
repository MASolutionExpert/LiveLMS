<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Event;

use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CourseBundle\Entity\CGroup;
use LiveLMS\CourseBundle\Entity\CStudentPublication;

/**
 * Dispatched once a teacher has created a new assignment (not a learner submission).
 */
class AssignmentCreatedEvent extends AbstractEvent
{
    public function getAssignment(): ?CStudentPublication
    {
        return $this->data['assignment'] ?? null;
    }

    public function getCourse(): ?Course
    {
        return $this->data['course'] ?? null;
    }

    public function getSession(): ?Session
    {
        return $this->data['session'] ?? null;
    }

    public function getGroup(): ?CGroup
    {
        return $this->data['group'] ?? null;
    }
}
