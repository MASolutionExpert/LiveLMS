<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Repository;

use LiveLMS\CoreBundle\Entity\Sequence;
use LiveLMS\CoreBundle\Repository\SequenceRepository;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;

class SequenceRepositoryTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testCreate(): void
    {
        $em = $this->getEntityManager();
        $repo = self::getContainer()->get(SequenceRepository::class);

        $sequence = (new Sequence())
            ->setTitle('Sequence 1')
            ->setGraph('')
        ;
        $this->assertHasNoEntityViolations($sequence);
        $em->persist($sequence);
        $em->flush();

        $this->assertFalse($sequence->hasGraph());
        $this->assertSame('Sequence 1', (string) $sequence);
        $this->assertFalse($sequence->getUnSerializeGraph());
        $this->assertSame(1, $repo->count([]));
    }
}
