<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CourseBundle\Entity\CSurvey;
use LiveLMS\CourseBundle\Entity\CSurveyQuestion;

class Survey extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'survey';
    }

    public function getCategory(): string
    {
        return 'interaction';
    }

    public function getIcon(): string
    {
        return 'mdi-form-dropdown';
    }

    public function getLink(): string
    {
        return '/resources/survey/:nodeId/';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'surveys' => CSurvey::class,
            'survey_questions' => CSurveyQuestion::class,
        ];
    }
}
