<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CourseBundle\Entity\CCalendarEvent;
use LiveLMS\CourseBundle\Entity\CCalendarEventAttachment;

class Agenda extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'agenda';
    }

    public function getIcon(): string
    {
        return 'mdi-calendar-text';
    }

    public function getLink(): string
    {
        return '/resources/ccalendarevent';
    }

    public function getCategory(): string
    {
        return 'authoring';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'events' => CCalendarEvent::class,
            'event_attachments' => CCalendarEventAttachment::class,
        ];
    }
}
