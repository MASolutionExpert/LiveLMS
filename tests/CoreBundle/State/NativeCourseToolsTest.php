<?php

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\State;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class NativeCourseToolsTest extends KernelTestCase
{
    public function testRetiredRoutesAreAbsentAndAccountServicesRemain(): void
    {
        self::bootKernel();
        $routes = self::getContainer()->get('router')->getRouteCollection();
        $paths = [];
        foreach ($routes as $route) {
            $paths[] = $route->getPath();
        }
        self::assertDoesNotMatchRegularExpression('~^/(?:academy|social(?:-network)?|resources/forum|api/(?:c_)?forum[^/]*)(?:/|$)~mi', implode("\n", $paths));
        self::assertNotContains('/api/usergroups/{usergroupId}/messages', $paths);
        self::assertContains('/account/personal-data/export-options', $paths);
        self::assertContains('/account/terms-and-conditions/{userId}', $paths);
    }
}
