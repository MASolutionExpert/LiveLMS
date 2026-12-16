<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Event;

class ExerciseEndedEvent extends AbstractEvent
{
    public function getTrackingExeId(): ?int
    {
        return $this->data['exe_id'] ?? null;
    }
}
