<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CourseBundle\Entity\CForum;
use LiveLMS\CourseBundle\Entity\CForumAttachment;
use LiveLMS\CourseBundle\Entity\CForumCategory;
use LiveLMS\CourseBundle\Entity\CForumPost;
use LiveLMS\CourseBundle\Entity\CForumThread;

class Forum extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'forum';
    }

    public function getCategory(): string
    {
        return 'authoring';
    }

    public function getLink(): string
    {
        return '/resources/forum/:nodeId/';
    }

    public function getIcon(): string
    {
        return 'mdi-comment-quote';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'forums' => CForum::class,
            'forum_attachments' => CForumAttachment::class,
            'forum_categories' => CForumCategory::class,
            'forum_posts' => CForumPost::class,
            'forum_threads' => CForumThread::class,
        ];
    }
}
