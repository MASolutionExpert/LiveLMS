<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller\Api;

use LiveLMS\CoreBundle\ApiResource\Portfolio\PortfolioForm;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final class PortfolioFormAction
{
    public function __invoke(): PortfolioForm
    {
        return new PortfolioForm();
    }
}
