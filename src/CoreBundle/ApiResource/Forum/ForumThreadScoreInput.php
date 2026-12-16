<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\ApiResource\Forum;

final class ForumThreadScoreInput
{
    public ?int $userId = null;

    public ?float $score = null;
}
