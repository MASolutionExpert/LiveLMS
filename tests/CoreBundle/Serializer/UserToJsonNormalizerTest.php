<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Serializer;

use LiveLMS\CoreBundle\Serializer\UserToJsonNormalizer;
use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class UserToJsonNormalizerTest extends WebTestCase
{
    use LiveLMSTestTrait;

    public function testSerialize(): void
    {
        $serializer = static::getContainer()->get(UserToJsonNormalizer::class);

        $student = $this->createUser('student');
        $result = $serializer->getPersonalDataToJson($student->getId(), []);
        $this->assertStringContainsString('student', $result);
    }
}
