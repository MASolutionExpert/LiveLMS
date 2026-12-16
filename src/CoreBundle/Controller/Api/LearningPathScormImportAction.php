<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\Api;

use LiveLMS\CoreBundle\ApiResource\LearningPath\LearningPathScormImport;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class LearningPathScormImportAction
{
    public function __invoke(): LearningPathScormImport
    {
        return new LearningPathScormImport();
    }
}
