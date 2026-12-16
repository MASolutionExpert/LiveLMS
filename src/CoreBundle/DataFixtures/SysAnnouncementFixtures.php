<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\DataFixtures;

use DateTime;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\SysAnnouncement;
use Symfony\Contracts\Translation\TranslatorInterface;

class SysAnnouncementFixtures extends Fixture
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {}

    public function load(ObjectManager $manager): void
    {
        $url = $this->getReference(AccessUserFixtures::ACCESS_URL_REFERENCE, AccessUrl::class);
        $content = $this->translator->trans(
            '<p><img src="/img/document/images/mr_livelms/svg/collaborative.svg" width="320" height="340" /></p>'
            .' If this is your first time using LiveLMS, make sure you check the side menu to find your way through'
            .' its many features. If you need help, you will find'
            .' <a href="https://github.com/MASolutionExpert/LiveLMS/tree/main/docs">our official docs</a> can help for standard documentation, while'
            .' our <a href="https://github.com/MASolutionExpert/LiveLMS/discussions">online forum</a> can help'
            .' share ideas and find answers from other LiveLMS users.'
        );

        $sysAnnouncement = (new SysAnnouncement())
            ->setTitle($this->translator->trans('Welcome to LiveLMS!'))
            ->setContent($content)
            ->setUrl($url)
            ->setDateStart(new DateTime())
            ->setDateEnd(new DateTime('now +30 days'))
            ->addRole('ROLE_ADMIN')
            ->addRole('ROLE_GLOBAL_ADMIN')
        ;

        $manager->persist($sysAnnouncement);
        $manager->flush();
    }
}
