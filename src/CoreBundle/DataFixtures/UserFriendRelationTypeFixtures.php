<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use LiveLMS\CoreBundle\Entity\UserFriendRelationType;

class UserFriendRelationTypeFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // @todo add translations
        $list = [
            'Unknown',
            'My parents',
            'My friends',
            'My real friends',
            'My enemies',
            'Contact deleted',
        ];

        foreach ($list as $title) {
            $userFriend = (new UserFriendRelationType())
                ->setTitle($title)
            ;
            $manager->persist($userFriend);
        }

        $manager->flush();
    }
}
