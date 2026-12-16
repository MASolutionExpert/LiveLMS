<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Gedmo\Tree\Entity\Repository\NestedTreeRepository;
use LiveLMS\CoreBundle\Entity\XApiCmi5Item;

/**
 * @extends NestedTreeRepository<XApiCmi5Item>
 */
class XApiCmi5ItemRepository extends NestedTreeRepository
{
    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct($em, $em->getClassMetadata(XApiCmi5Item::class));
    }
}
