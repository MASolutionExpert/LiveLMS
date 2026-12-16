<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CourseBundle\Component\CourseCopy\CommonCartridge\Export\Interfaces;

/**
 * CC Organization Interface.
 */
interface CcIOrganization
{
    public function addItem(CcIItem &$item);

    public function hasItems();

    public function attrValue(&$nod, $name, $ns = null);

    public function processOrganization(&$node, &$doc);
}
