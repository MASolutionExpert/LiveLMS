<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\ApiResource\CourseInvitation;

use Symfony\Component\Validator\Constraints as Assert;

final class CourseInvitationWriteInput
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email = '';
}
