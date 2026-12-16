<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle;

use LiveLMS\CoreBundle\DependencyInjection\Compiler\PluginEntityPass;
use LiveLMS\CoreBundle\DependencyInjection\Compiler\PluginEventSubscriberPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class LiveLMSCoreBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container
            ->addCompilerPass(new PluginEventSubscriberPass())
            ->addCompilerPass(new PluginEntityPass())
        ;
    }
}
