<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\PluginBundle\XApi\ToolExperience\Statement;

use LiveLMS\CoreBundle\Entity\Portfolio;
use LiveLMS\PluginBundle\XApi\ToolExperience\Activity\PortfolioCategory;

/**
 * Class PortfolioItem.
 */
abstract class PortfolioItem extends BaseStatement
{
    protected Portfolio $item;

    public function __construct(Portfolio $item)
    {
        $this->item = $item;
    }

    protected function generateContext(): array
    {
        $context = parent::generateContext();

        $category = $this->item->getCategory();

        if ($category) {
            $categoryActivity = new PortfolioCategory($category);
            $context = $this->mergeGroupingActivity($context, $categoryActivity->generate());
        }

        return $context;
    }
}
