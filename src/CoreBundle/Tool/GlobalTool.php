<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\User;

class GlobalTool extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'global';
    }

    public function getIcon(): string
    {
        return 'mdi-';
    }

    public function getLink(): string
    {
        return '/resources/chat';
    }

    public function getCategory(): string
    {
        return 'admin';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'urls' => AccessUrl::class,
            'courses' => Course::class,
            'users' => User::class,
        ];
    }
}
