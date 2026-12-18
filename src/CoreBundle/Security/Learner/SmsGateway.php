<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Security\Learner;

use SensitiveParameter;

interface SmsGateway
{
    public function send(string $url, #[SensitiveParameter] string $key, #[SensitiveParameter] string $phone, #[SensitiveParameter] string $code, string $id): bool;
}
