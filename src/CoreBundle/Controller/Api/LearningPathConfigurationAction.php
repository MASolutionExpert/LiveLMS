<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\Api;

use LiveLMS\CoreBundle\ApiResource\LearningPath\LearningPathConfiguration;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class LearningPathConfigurationAction
{
    public function __invoke(): LearningPathConfiguration
    {
        return new LearningPathConfiguration();
    }
}
