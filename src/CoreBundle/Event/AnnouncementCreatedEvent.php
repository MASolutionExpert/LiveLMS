<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Event;

use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\Session;
use LiveLMS\CourseBundle\Entity\CAnnouncement;
use LiveLMS\CourseBundle\Entity\CGroup;

/**
 * Dispatched once a new course announcement has been saved from the announcements tool.
 */
class AnnouncementCreatedEvent extends AbstractEvent
{
    public function getAnnouncement(): ?CAnnouncement
    {
        return $this->data['announcement'] ?? null;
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

    /**
     * The normalized recipient selection: ['everyone'] or a list of "USER:<id>"/"GROUP:<id>".
     *
     * @return array<int, string>
     */
    public function getRecipients(): array
    {
        return $this->data['recipients'] ?? [];
    }

    /**
     * Whether the announcement is scheduled for a later delivery date.
     */
    public function isScheduled(): bool
    {
        return (bool) ($this->data['scheduled'] ?? false);
    }
}
