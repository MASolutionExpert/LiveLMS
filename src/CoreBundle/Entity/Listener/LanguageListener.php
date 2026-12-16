<?php

/* See license terms in /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Entity\Listener;

use Doctrine\ORM\Event\PostPersistEventArgs;
use LiveLMS\CoreBundle\Entity\Language;

class LanguageListener
{
    public function postPersist(Language $language, PostPersistEventArgs $args): void
    {
        if ($language->getParent()) {
            $newIsoCode = $language->generateIsoCodeForChild();

            $language->setIsocode($newIsoCode);

            $args->getObjectManager()->flush();
        }
    }
}
