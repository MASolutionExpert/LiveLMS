<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Event;

use LiveLMS\CoreBundle\Entity\PortfolioComment;

class PortfolioCommentScoredEvent extends AbstractEvent
{
    public function getComment(): ?PortfolioComment
    {
        return $this->data['comment'] ?? null;
    }
}
