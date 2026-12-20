<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CourseBundle\Entity\CForum;
use LiveLMS\CourseBundle\Entity\CForumAttachment;
use LiveLMS\CourseBundle\Entity\CForumCategory;
use LiveLMS\CourseBundle\Entity\CForumPost;
use LiveLMS\CourseBundle\Entity\CForumThread;

use Symfony\Component\DependencyInjection\Attribute\When;

// Reproduce historical resource IDs for archived-data tests only.
#[When(env: 'test')]
final class FormerDiscussionFixtures extends AbstractTool
{
    public function getTitle(): string
    {
        return 'archived_discussions';
    }

    public function getCategory(): string
    {
        return '';
    }

    public function getLink(): string
    {
        return '';
    }

    public function getIcon(): string
    {
        return '';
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
