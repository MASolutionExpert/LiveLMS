<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Repository;

use LiveLMS\CoreBundle\Entity\Language;
use LiveLMS\CoreBundle\Repository\LanguageRepository;
use LiveLMS\Tests\AbstractApiTest;
use LiveLMS\Tests\LiveLMSTestTrait;

class LanguageRepositoryTest extends AbstractApiTest
{
    use LiveLMSTestTrait;

    public function testGetAllAvailable(): void
    {
        $em = $this->getEntityManager();
        $repo = self::getContainer()->get(LanguageRepository::class);

        // LanguageFixtures enables every language it ships, so the filter only has
        // something to leave out once an unavailable language exists.
        $availableCountBefore = \count($repo->getAllAvailable()->getQuery()->getResult());

        $language = (new Language())
            ->setAvailable(false)
            ->setOriginalName('unavailable')
            ->setEnglishName('unavailable')
            ->setIsocode('una')
        ;
        $em->persist($language);
        $em->flush();

        $this->assertCount($availableCountBefore, $repo->getAllAvailable()->getQuery()->getResult());
        $this->assertCount($availableCountBefore, $repo->getAllAvailableToArray(true));
    }

    public function testFindAllSubLanguages(): void
    {
        $repo = self::getContainer()->get(LanguageRepository::class);
        $languages = $repo->findAllSubLanguages();

        $this->assertNotNull($languages);
        $this->assertCount(0, $languages);
    }
}
