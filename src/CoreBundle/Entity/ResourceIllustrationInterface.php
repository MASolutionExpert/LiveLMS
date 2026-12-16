<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Entity;

interface ResourceIllustrationInterface
{
    public function getResourceNode(): ?ResourceNode;

    public function getDefaultIllustration(int $size): string;
}
