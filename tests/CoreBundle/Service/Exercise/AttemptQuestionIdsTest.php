<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service\Exercise;

use LiveLMS\CoreBundle\Service\Exercise\AttemptQuestionIds;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class AttemptQuestionIdsTest extends TestCase
{
    public function testLegacyOrderAndDuplicateIds(): void
    {
        self::assertSame([12, 4, 9], AttemptQuestionIds::parse(' 12;4,,012;9,0,4,', strict: true));
        self::assertSame([], AttemptQuestionIds::parse(''));
    }

    public function testDisplayNeverCoercesMalformedValuesToAQuestion(): void
    {
        self::assertSame([7], AttemptQuestionIds::parse('3x,7,8.5,-9,999999999999999999999999'));
    }

    public function testScoringRefusesMalformedLists(): void
    {
        $this->expectException(BadRequestHttpException::class);
        AttemptQuestionIds::parse('2,3x', strict: true);
    }
}
