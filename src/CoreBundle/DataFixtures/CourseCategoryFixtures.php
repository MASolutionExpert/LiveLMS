<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\CourseCategory;

class CourseCategoryFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $list = [
            [
                'name' => 'Language skills',
                'code' => 'LANG',
            ],
            [
                'name' => 'PC Skills',
                'code' => 'PC',
            ],
            [
                'name' => 'Projects',
                'code' => 'PROJ',
            ],
        ];

        $url = $this->getReference(AccessUserFixtures::ACCESS_URL_REFERENCE, AccessUrl::class);

        foreach ($list as $key => $data) {
            $courseCategory = (new CourseCategory())
                ->setTitle($data['name'])
                ->setCode($data['code'])
                ->setTreePos($key + 1)
                ->addUrl($url)
            ;
            $manager->persist($courseCategory);
        }

        $manager->flush();
    }
}
