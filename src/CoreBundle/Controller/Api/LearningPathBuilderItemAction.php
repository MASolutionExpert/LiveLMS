<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\Api;

use LiveLMS\CoreBundle\ApiResource\LearningPath\LearningPathBuilderItemUpdateInput;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class LearningPathBuilderItemAction
{
    public function __invoke(): LearningPathBuilderItemUpdateInput
    {
        return new LearningPathBuilderItemUpdateInput();
    }
}
