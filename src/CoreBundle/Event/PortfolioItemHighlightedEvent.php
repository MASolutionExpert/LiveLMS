<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Event;

use LiveLMS\CoreBundle\Entity\Portfolio;

class PortfolioItemHighlightedEvent extends AbstractEvent
{
    public function getPortfolio(): ?Portfolio
    {
        return $this->data['portfolio'] ?? null;
    }
}
