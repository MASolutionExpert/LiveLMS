<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Event;

use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\GradebookEvaluation;
use LiveLMS\CoreBundle\Entity\GradebookResult;
use LiveLMS\CoreBundle\Entity\Session;

/**
 * Dispatched after a teacher saved learner scores on a Gradebook evaluation.
 */
class GradebookResultsSavedEvent extends AbstractEvent
{
    public function getEvaluation(): ?GradebookEvaluation
    {
        return $this->data['evaluation'] ?? null;
    }

    /**
     * The results whose score was set by this action.
     *
     * @return array<int, GradebookResult>
     */
    public function getResults(): array
    {
        return $this->data['results'] ?? [];
    }

    public function getCourse(): ?Course
    {
        return $this->data['course'] ?? null;
    }

    public function getSession(): ?Session
    {
        return $this->data['session'] ?? null;
    }
}
