<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Session;

use LiveLMS\CoreBundle\Settings\SettingsManager;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final readonly class SessionTiming
{
    private const int DEFAULT_WARNING = 180;
    private const string KEEP_ALIVE = '_session_keep_alive_at';

    public function __construct(
        private SettingsManager $settings,
        private ClockInterface $clock,
    ) {}

    public function lifetime(SessionInterface $session): int
    {
        $cookie = $session->getMetadataBag()->getLifetime();

        // Browser-session cookies do not express a server retention time.
        return $cookie > 1 ? $cookie : max(0, (int) \ini_get('session.gc_maxlifetime'));
    }

    /**
     * @return array{enabled: bool, isAuthenticated: bool, lifetime: int, warningSeconds: int, expiresAt: int, logoutUrl: string}
     */
    public function status(Request $request): array
    {
        $lifetime = 0;
        $warning = 0;
        $expires = 0;
        if ('true' === $this->settings->getSetting('security.session_expiration_warning_enabled', true)) {
            $session = $request->getSession();
            if (!$session->isStarted()) {
                $session->start();
            }
            $now = $this->clock->now()->getTimestamp();
            $session->set(self::KEEP_ALIVE, $now);
            $lifetime = $this->lifetime($session);
            $seconds = (int) $this->settings->getSetting('security.session_expiration_warning_seconds', true);
            $warning = max(0, min($seconds > 0 ? $seconds : self::DEFAULT_WARNING, $lifetime - 1));
            $expires = $lifetime > 0 ? $now + $lifetime : 0;
        }

        return [
            'enabled' => $warning > 0,
            'isAuthenticated' => true,
            'lifetime' => $lifetime,
            'warningSeconds' => $warning,
            'expiresAt' => $expires,
            'logoutUrl' => '/logout',
        ];
    }
}
