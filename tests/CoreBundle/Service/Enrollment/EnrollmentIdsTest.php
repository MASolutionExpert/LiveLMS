<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service\Enrollment;

use LiveLMS\CoreBundle\Service\Enrollment\EnrollmentIds;
use PHPUnit\Framework\TestCase;

final class EnrollmentIdsTest extends TestCase
{
    public function testMalformedSelectionsFailAsAUnit(): void
    {
        foreach ([null, false, 0, '1', ['id' => 1], [1, false], [1, 2.0], [1, 0], [1, -1], [1, '2'], [1, []]] as $input) {
            self::assertNull(EnrollmentIds::parse($input));
        }
        self::assertNull(EnrollmentIds::parse([1, 1, 1], limit: 2));
        self::assertSame([2, 1], EnrollmentIds::parse([2, 1, 2], limit: 3));
        self::assertSame([], EnrollmentIds::parse([]));
    }

    public function testAccountFormAllowsDecimalStringsWithoutLossyCasting(): void
    {
        self::assertSame([3, 1], EnrollmentIds::parse(['3', 1, 3], allowStrings: true));
        foreach (['2.0', '1e3', '0', '-1', '3x', '999999999999999999999999', true] as $input) {
            self::assertNull(EnrollmentIds::parse([1, $input], allowStrings: true));
        }
    }
}
