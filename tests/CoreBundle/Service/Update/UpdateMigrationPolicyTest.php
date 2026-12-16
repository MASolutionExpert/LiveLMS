<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service\Update;

use LiveLMS\CoreBundle\Service\Update\UpdateMigrationPolicy;
use PHPUnit\Framework\TestCase;

final class UpdateMigrationPolicyTest extends TestCase
{
    public function testCurrentMigrationSeriesUsesV320(): void
    {
        $policy = new UpdateMigrationPolicy();

        self::assertSame('V320', $policy->getMigrationSeries());
        self::assertSame('src/CoreBundle/Migrations/Schema/V320/', $policy->getMigrationPathPrefix());
        self::assertSame('LiveLMS\CoreBundle\Migrations\Schema\V320\\', $policy->getMigrationClassPrefix());
    }

    public function testCurrentV320MigrationPathAndClassAreAccepted(): void
    {
        $policy = new UpdateMigrationPolicy();

        self::assertTrue($policy->isSupportedMigrationPath('src/CoreBundle/Migrations/Schema/V320/Version20261216010000.php'));
        self::assertTrue($policy->isSupportedMigrationClass('LiveLMS\CoreBundle\Migrations\Schema\V320\Version20261216010000'));
    }

    public function testLegacyAndArbitraryMigrationPathsAreRejected(): void
    {
        $policy = new UpdateMigrationPolicy();

        self::assertFalse($policy->isSupportedMigrationPath('src/CoreBundle/Migrations/Schema/V310/Version20261216000000.php'));
        self::assertFalse($policy->isSupportedMigrationPath('src/CoreBundle/Migrations/Schema/V320/Unexpected.php'));
        self::assertFalse($policy->isSupportedMigrationPath('src/OtherBundle/Migrations/Schema/V320/Version20261216010000.php'));
        self::assertTrue($policy->isMigrationPath('src/CoreBundle/Migrations/Schema/V310/Version20261216000000.php'));
        self::assertFalse($policy->isMigrationPath('src/OtherBundle/Migrations/Schema/V320/Version20261216010000.php'));
    }

    public function testLegacyMigrationClassIsRejected(): void
    {
        $policy = new UpdateMigrationPolicy();

        self::assertFalse($policy->isSupportedMigrationClass('LiveLMS\CoreBundle\Migrations\Schema\V310\Version20260731124500'));
        self::assertFalse($policy->isSupportedMigrationClass('Other\Migrations\Schema\V320\Version20261216010000'));
    }
}
