<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\Api;

use LiveLMS\CoreBundle\ApiResource\Portfolio\PortfolioCommentForm;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final class PortfolioCommentFormAction
{
    public function __invoke(): PortfolioCommentForm
    {
        return new PortfolioCommentForm();
    }
}
