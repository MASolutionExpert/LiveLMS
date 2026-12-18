<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Conference;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use const JSON_THROW_ON_ERROR;

final readonly class PlugNmeetClient
{
    public function __construct(
        private HttpClientInterface $http,
        #[Autowire('%env(default::PLUGNMEET_ORIGIN)%')]
        private ?string $origin,
        #[Autowire('%env(default::PLUGNMEET_API_KEY)%')]
        private ?string $key,
        #[Autowire('%env(default::PLUGNMEET_API_SECRET)%')]
        private ?string $secret,
    ) {}

    public function configured(): bool
    {
        return 1 === preg_match('~\Ahttps://[a-z0-9.-]+(?::[0-9]{1,5})?/?\z~i', $this->origin ?? '')
            && '' !== trim($this->key ?? '') && '' !== trim($this->secret ?? '');
    }

    /**
     * Only call after the LMS has authorized this user for this scheduled room.
     */
    public function joinUrl(string $room, int $userId, string $displayName, bool $moderator): ?string
    {
        if (!$this->configured() || '' === trim($room) || $userId < 1 || '' === trim($displayName)) {
            return null;
        }
        $origin = rtrim($this->origin, '/');
        $body = json_encode([
            'room_id' => $room,
            'user_info' => [
                'user_id' => 'lms-'.$userId,
                'name' => $displayName,
                'is_admin' => $moderator,
                'user_metadata' => ['record_webcam' => false],
            ],
        ], JSON_THROW_ON_ERROR);

        try {
            $response = $this->http->request('POST', $origin.'/auth/room/getJoinToken', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'API-KEY' => $this->key,
                    'HASH-SIGNATURE' => hash_hmac('sha256', $body, $this->secret),
                ],
                'body' => $body,
                'max_redirects' => 0,
                'max_duration' => 8,
                'extra' => ['trace_content' => false],
            ]);
            if (200 !== $response->getStatusCode()) {
                return null;
            }
            $data = $response->toArray();
        } catch (ExceptionInterface) {
            return null;
        }
        $token = $data['token'] ?? null;
        if (true !== ($data['status'] ?? false) || !\is_string($token) || '' === trim($token)) {
            return null;
        }

        return $origin.'/?access_token='.rawurlencode($token);
    }
}
