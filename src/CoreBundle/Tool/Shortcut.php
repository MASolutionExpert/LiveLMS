<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CourseBundle\Entity\CShortcut;
use LiveLMS\LtiBundle\Entity\ExternalTool;

class Shortcut extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'shortcuts';
    }

    public function getIcon(): string
    {
        return 'mdi';
    }

    public function getLink(): string
    {
        return '/';
    }

    public function getCategory(): string
    {
        return 'admin';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'shortcuts' => CShortcut::class,
            'external_tools' => ExternalTool::class,
        ];
    }
}
