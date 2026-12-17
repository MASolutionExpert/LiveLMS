<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Security;

enum PasswordRenewal
{
    case Temporary;
    case FirstLogin;
    case Requested;
    case Rotation;
}
