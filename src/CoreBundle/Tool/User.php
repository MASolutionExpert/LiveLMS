<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CoreBundle\Entity\MessageAttachment;
use LiveLMS\CoreBundle\Entity\PersonalFile;
use LiveLMS\CoreBundle\Entity\SocialPostAttachment;
use LiveLMS\CoreBundle\Entity\TicketMessageAttachment;

class User extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'user';
    }

    public function getTitleToShow(): string
    {
        return 'Users';
    }

    public function getIcon(): string
    {
        return 'mdi-user';
    }

    public function getLink(): string
    {
        return '/';
    }

    public function getCategory(): string
    {
        return 'interaction';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'files' => PersonalFile::class,
            'message_attachments' => MessageAttachment::class,
            'ticket_message_attachments' => TicketMessageAttachment::class,
            'social_post_attachments' => SocialPostAttachment::class,
        ];
    }
}
