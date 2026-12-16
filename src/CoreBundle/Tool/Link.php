<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CourseBundle\Entity\CLink;
use LiveLMS\CourseBundle\Entity\CLinkCategory;

class Link extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'link';
    }

    public function getCategory(): string
    {
        return 'authoring';
    }

    public function getIcon(): string
    {
        return 'mdi-file-link';
    }

    public function getLink(): string
    {
        return '/resources/links/:nodeId/';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'links' => CLink::class,
            'link_categories' => CLinkCategory::class,
        ];
    }
}
