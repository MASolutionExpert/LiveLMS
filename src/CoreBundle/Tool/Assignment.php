<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CourseBundle\Entity\CStudentPublication;
use LiveLMS\CourseBundle\Entity\CStudentPublicationAssignment;
use LiveLMS\CourseBundle\Entity\CStudentPublicationComment;
use LiveLMS\CourseBundle\Entity\CStudentPublicationCorrection;

class Assignment extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'student_publication';
    }

    public function getTitleToShow(): string
    {
        return 'Assignments';
    }

    public function getLink(): string
    {
        return '/resources/assignment/:nodeId';
    }

    public function getIcon(): string
    {
        return 'mdi-inbox-full';
    }

    public function getCategory(): string
    {
        return 'interaction';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'student_publications' => CStudentPublication::class,
            'student_publications_assignments' => CStudentPublicationAssignment::class,
            'student_publications_comments' => CStudentPublicationComment::class,
            'student_publications_corrections' => CStudentPublicationCorrection::class,
        ];
    }
}
