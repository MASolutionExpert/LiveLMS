<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CourseBundle\Entity\CWiki;

class Wiki extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'wiki';
    }

    public function getIcon(): string
    {
        return 'mdi-view-dashboard-edit';
    }

    public function getLink(): string
    {
        return '/resources/wiki/:nodeId/';
    }

    public function getCategory(): string
    {
        return 'interaction';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'wikis' => CWiki::class,
        ];
    }
}
