<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use LiveLMS\CoreBundle\Entity\CourseType;

class CourseTypeFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $list = [
            'All tools',
            'Entry exam',
        ];

        foreach ($list as $name) {
            $courseType = (new CourseType())
                ->setTitle($name)
            ;
            $manager->persist($courseType);
        }
        $manager->flush();
    }
}
