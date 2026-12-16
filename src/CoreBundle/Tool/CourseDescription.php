<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CourseBundle\Entity\CCourseDescription;

class CourseDescription extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'course_description';
    }

    public function getLink(): string
    {
        return '/resources/course-description/:nodeId/';
    }

    public function getIcon(): string
    {
        return 'mdi-apple-safari';
    }

    public function getCategory(): string
    {
        return 'authoring';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'course_descriptions' => CCourseDescription::class,
        ];
    }
}
