<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Repository;

use LiveLMS\CoreBundle\Entity\ExtraField;
use LiveLMS\CoreBundle\Repository\ExtraFieldRepository;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;

class ExtraFieldRepositoryTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testGetExtraFields(): void
    {
        $repo = static::getContainer()->get(ExtraFieldRepository::class);
        $this->assertNotNull($repo->getExtraFields(ExtraField::USER_FIELD_TYPE));
    }
}
