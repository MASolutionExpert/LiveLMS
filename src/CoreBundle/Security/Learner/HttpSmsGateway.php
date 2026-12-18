<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Security\Learner;

use SensitiveParameter;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

final class HttpSmsGateway implements SmsGateway
{
    public function send(string $url, #[SensitiveParameter] string $key, #[SensitiveParameter] string $phone, #[SensitiveParameter] string $code, string $id): bool
    {
        // Do not pass message bodies or credentials through the application profiler.
        $http = HttpClient::create();
        for ($i = 0; $i < 2; ++$i) {
            try {
                $status = $http->request('POST', $url, ['auth_bearer' => $key, 'headers' => ['Idempotency-Key' => $id], 'json' => ['to' => $phone, 'code' => $code], 'max_redirects' => 0, 'max_duration' => 4])->getStatusCode();
                if ($status < 500) {
                    return $status >= 200 && $status < 300;
                }
            } catch (ExceptionInterface) {
                continue;
            }
        }

        return false;
    }
}
