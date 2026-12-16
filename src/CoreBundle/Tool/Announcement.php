<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CourseBundle\Entity\CAnnouncement;
use LiveLMS\CourseBundle\Entity\CAnnouncementAttachment;

class Announcement extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'announcement';
    }

    public function getIcon(): string
    {
        return 'mdi-bullhorn';
    }

    public function getLink(): string
    {
        return '/resources/announcement/:nodeId/';
    }

    public function getCategory(): string
    {
        return 'authoring';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'announcements' => CAnnouncement::class,
            'announcements_attachments' => CAnnouncementAttachment::class,
        ];
    }
}
