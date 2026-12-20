<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Entity\Listener;

use Doctrine\ORM\Event\PrePersistEventArgs;
use Exception;
use LiveLMS\CoreBundle\Entity\UserRelUser;

class UserRelUserListener
{
    public function __construct() {}

    public function prePersist(UserRelUser $userRelUser, PrePersistEventArgs $args): void
    {
        // User cannot be connected to himself
        if ($userRelUser->getFriend()->getUsername() === $userRelUser->getUser()->getUsername()) {
            throw new Exception('Invalid relation UserRelUser');
        }
    }
}
