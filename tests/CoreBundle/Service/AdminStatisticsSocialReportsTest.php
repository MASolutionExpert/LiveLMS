<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service;

use LiveLMS\CoreBundle\Service\AdminStatistics\AdminStatisticsQueryService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Verify the removed Community report cannot be accessed. */
final class AdminStatisticsSocialReportsTest extends KernelTestCase
{
    public function testContactsReportIsUnavailable(): void
    {
        self::bootKernel();
        $this->expectException(NotFoundHttpException::class);
        self::getContainer()->get(AdminStatisticsQueryService::class)->getReport('friends');
    }
}
