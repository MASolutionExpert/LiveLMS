<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Conference;

use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use const JSON_THROW_ON_ERROR;
use const LOCK_EX;

final readonly class PlugNmeetClient
{
    private ?string $origin;
    private ?string $key;
    private ?string $secret;
    private bool $screen;
    private bool $whiteboard;

    public function __construct(
        private HttpClientInterface $http,
        #[Autowire('%env(default::PLUGNMEET_ORIGIN)%')]
        ?string $origin,
        #[Autowire('%env(default::PLUGNMEET_API_KEY)%')]
        ?string $key,
        #[Autowire('%env(default::PLUGNMEET_API_SECRET)%')]
        ?string $secret,
        ?PlugNmeetSettings $settings = null,
    ) {
        $config = $settings?->read();
        $this->origin = null === $config ? $origin : ($config['enabled'] ? $config['origin'] : null);
        $this->key = $config['key'] ?? $key;
        $this->secret = $config['secret'] ?? $secret;
        $this->screen = $config['screen'] ?? true;
        $this->whiteboard = $config['whiteboard'] ?? true;
    }

    public function authentic(string $body, string $token): bool
    {
        if (!$this->configured() || \strlen($this->secret) < 32 || \strlen($token) > 8192) {
            return false;
        }

        try {
            $claims = JWT::decode($token, new Key($this->secret, 'HS256'));
        } catch (Exception) {
            return false;
        }

        return ($claims->iss ?? null) === $this->key && isset($claims->exp)
            && \is_string($claims->sha256 ?? null)
            && hash_equals(base64_encode(hash('sha256', $body, true)), $claims->sha256);
    }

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

        return $this->issueJoinUrl($room, 'lms-'.$userId, $displayName, $moderator);
    }

    public function guestUrl(string $room, string $name): ?string
    {
        return $this->issueJoinUrl($room, 'guest-'.bin2hex(random_bytes(16)), $name, false);
    }

    private function issueJoinUrl(string $room, string $identity, string $displayName, bool $moderator): ?string
    {
        $origin = rtrim($this->origin, '/');
        $data = $this->request('getJoinToken', [
            'room_id' => $room,
            'user_info' => [
                'user_id' => $identity,
                'name' => $displayName,
                'is_admin' => $moderator,
                'user_metadata' => ['record_webcam' => false],
            ],
        ]);
        $token = $data['token'] ?? null;
        if (true !== ($data['status'] ?? false) || !\is_string($token) || '' === trim($token)) {
            return null;
        }

        return $origin.'/?access_token='.rawurlencode($token);
    }

    /**
     * Serialize join and end on this host. The caller retains the handle until response.
     */
    public function roomLock(int $id)
    {
        $path = sys_get_temp_dir().'/livelms-room-'.hash('sha256', __DIR__).'-'.($id % 256);
        $lock = fopen($path, 'c');
        if (!$lock || !flock($lock, LOCK_EX)) {
            throw new RuntimeException('Room busy');
        }

        return $lock;
    }

    public function end(string $room): bool
    {
        $result = $this->request('endRoom', ['room_id' => $room]);

        return true === ($result['status'] ?? false);
    }

    public function active(string $room): ?bool
    {
        $result = $this->request('isRoomActive', ['room_id' => $room]);

        return true === ($result['status'] ?? false) && \is_bool($result['is_active'] ?? null) ? $result['is_active'] : null;
    }

    public function start(string $room, string $title, int $minutes, string $portalUrl): bool
    {
        if ($minutes < 1) {
            return false;
        }
        // Never derive an event destination from the request Host header.
        $callback = [];
        if (preg_match('~\Ahttps://[a-z0-9.-]+(?::[0-9]{1,5})?(?:/[\w./-]*)?\z~i', $portalUrl)) {
            $callback['webhook_url'] = rtrim($portalUrl, '/').'/conference/plugnmeet/events';
        }
        $result = $this->request('create', [
            'room_id' => $room,
            'metadata' => $callback + [
                'room_title' => $title,
                'room_features' => [
                    'room_duration' => $minutes,
                    'allow_webcams' => true,
                    'mute_on_start' => true,
                    'allow_screen_share' => $this->screen,
                    'admin_only_webcams' => true,
                    'allow_view_other_webcams' => true,
                    'allow_view_other_users_list' => false,
                    'allow_raise_hand' => true,
                    'auto_gen_user_id' => false,
                    'recording_features' => ['is_allow' => false, 'is_allow_cloud' => false, 'is_allow_local' => false],
                    'chat_features' => ['is_allow' => true, 'is_allow_file_upload' => false],
                    'shared_note_pad_features' => ['is_allow' => false],
                    'whiteboard_features' => ['is_allow' => $this->whiteboard],
                    'external_media_player_features' => ['is_allow' => false],
                    'waiting_room_features' => ['is_active' => false],
                    'breakout_room_features' => ['is_allow' => false],
                    'display_external_link_features' => ['is_allow' => false],
                ],
            ],
        ]);

        return true === ($result['status'] ?? false);
    }

    private function request(string $method, array $payload): ?array
    {
        if (!$this->configured()) {
            return null;
        }
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        try {
            $response = $this->http->request('POST', rtrim($this->origin, '/').'/auth/room/'.$method, [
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

            return $response->toArray();
        } catch (ExceptionInterface) {
            return null;
        }
    }
}
