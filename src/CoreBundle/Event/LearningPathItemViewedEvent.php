<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Event;

class LearningPathItemViewedEvent extends AbstractEvent
{
    public function getItemViewId(): ?int
    {
        return $this->data['item_view_id'] ?? null;
    }
}
