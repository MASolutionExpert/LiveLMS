<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use LiveLMS\CoreBundle\Entity\ResourceFormat;

class ResourceFormatFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $list = [
            [
                'name' => 'html',
            ],
            [
                'name' => 'txt',
            ],
        ];

        foreach ($list as $key => $data) {
            $resourceFormat = (new ResourceFormat())
                ->setTitle($data['name'])
            ;
            $manager->persist($resourceFormat);
        }

        $manager->flush();
    }
}
