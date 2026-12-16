<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CoreBundle\Entity\GradebookCategory;
use LiveLMS\CoreBundle\Entity\GradebookEvaluation;
use LiveLMS\CoreBundle\Entity\GradebookLink;

class Gradebook extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'gradebook';
    }

    public function getTitleToShow(): string
    {
        return 'Assessments';
    }

    public function getLink(): string
    {
        return '/resources/gradebook/:nodeId/';
    }

    public function getIcon(): string
    {
        return 'mdi-certificate';
    }

    public function getCategory(): string
    {
        return 'authoring';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'gradebooks' => GradebookCategory::class,
            'gradebook_links' => GradebookLink::class,
            'gradebook_evaluations' => GradebookEvaluation::class,
        ];
    }
}
