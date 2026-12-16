<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CoreBundle\Entity\AttemptFeedback;
use LiveLMS\CoreBundle\Entity\AttemptFile;
use LiveLMS\CourseBundle\Entity\CQuiz;
use LiveLMS\CourseBundle\Entity\CQuizCategory;
use LiveLMS\CourseBundle\Entity\CQuizQuestion;
use LiveLMS\CourseBundle\Entity\CQuizQuestionCategory;

class Exercise extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'quiz';
    }

    public function getTitleToShow(): string
    {
        return 'Tests';
    }

    public function getIcon(): string
    {
        return 'mdi-order-bool-ascending-variant';
    }

    public function getLink(): string
    {
        return '/resources/exercise/:nodeId/';
    }

    public function getCategory(): string
    {
        return 'authoring';
    }

    public function getResourceTypes(): ?array
    {
        return [
            'exercises' => CQuiz::class,
            'questions' => CQuizQuestion::class,
            'question_categories' => CQuizQuestionCategory::class,
            'exercise_categories' => CQuizCategory::class,
            'attempt_file' => AttemptFile::class,
            'attempt_feedback' => AttemptFeedback::class,
        ];
    }
}
