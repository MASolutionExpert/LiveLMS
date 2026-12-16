<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Tool;

use LiveLMS\CoreBundle\Entity\Portfolio as PortfolioEntity;
use LiveLMS\CoreBundle\Entity\PortfolioComment;
use LiveLMS\CoreBundle\Enums\ToolIcon;

class Portfolio extends AbstractTool implements ToolInterface
{
    public function getTitle(): string
    {
        return 'portfolio';
    }

    public function getCategory(): string
    {
        return 'interaction';
    }

    public function getLink(): string
    {
        return '/resources/portfolio/:nodeId/';
    }

    public function getIcon(): string
    {
        return 'mdi-'.ToolIcon::PORTFOLIO->value;
    }

    public function getResourceTypes(): ?array
    {
        return [
            'portfolio_items' => PortfolioEntity::class,
            'portfolio_comments' => PortfolioComment::class,
        ];
    }
}
