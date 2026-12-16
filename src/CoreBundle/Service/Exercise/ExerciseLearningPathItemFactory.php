<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Exercise;

use InvalidArgumentException;
use LiveLMS\CourseBundle\Entity\CLp;
use LiveLMS\CourseBundle\Entity\CLpItem;
use LiveLMS\CourseBundle\Entity\CQuiz;

final class ExerciseLearningPathItemFactory
{
    public function create(
        CLp $learningPath,
        CQuiz $quiz,
        int $exerciseId,
        CLpItem $parent,
        int $displayOrder,
    ): CLpItem {
        if ($exerciseId <= 0) {
            throw new InvalidArgumentException('A persisted exercise is required to create a learning path item.');
        }
        if ($displayOrder <= 0) {
            throw new InvalidArgumentException('The learning path display order must be a positive integer.');
        }

        return (new CLpItem())
            ->setTitle($quiz->getTitle())
            ->setDescription('')
            ->setPath((string) $exerciseId)
            ->setRef('')
            ->setLp($learningPath)
            ->setItemType('quiz')
            ->setMaxScore($quiz->getMaxScore())
            ->setMaxTimeAllowed('0')
            ->setPrerequisite('0')
            ->setDisplayOrder($displayOrder)
            ->setParent($parent)
        ;
    }
}
