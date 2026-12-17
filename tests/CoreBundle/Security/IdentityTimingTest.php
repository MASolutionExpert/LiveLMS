<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Security;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Security\PasswordRenewal;
use LiveLMS\CoreBundle\Security\PasswordRenewalPolicy;
use LiveLMS\CoreBundle\Session\SessionTiming;
use LiveLMS\CoreBundle\Settings\SettingsManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class IdentityTimingTest extends TestCase
{
    public function testExpiryBoundary(): void
    {
        $now = new DateTime('2026-01-01 UTC');
        $user = new User();
        self::assertFalse($user->hasExpiredAt($now));
        $user->setExpirationDate(clone $now);
        self::assertFalse($user->hasExpiredAt((clone $now)->modify('-1 second')));
        self::assertTrue($user->hasExpiredAt($now));
        self::assertTrue($user->hasExpiredAt($now->modify('+1 second')));
    }

    public function testRenewalOrderAndRotationBoundary(): void
    {
        $clock = new MockClock('2026-01-31 UTC');
        $settings = $this->createStub(SettingsManager::class);
        $settings->method('getSetting')->willReturnCallback(static fn (string $key) => 'security.password_rotation_days' === $key ? '30' : 'true');
        $policy = new PasswordRenewalPolicy($settings, $this->createStub(EntityManagerInterface::class), $clock);
        $user = new User();
        $user->setPasswordRequestedAt(null);
        $user->setPasswordUpdatedAt(new DateTime('2026-01-01 UTC'));
        self::assertNull($policy->reason($user));
        $clock->sleep(86400);
        self::assertSame(PasswordRenewal::Rotation, $policy->reason($user));
        $user->setPasswordRequestedAt(new DateTime('2026-01-31 UTC'));
        self::assertSame(PasswordRenewal::FirstLogin, $policy->reason($user));
        $user->markTemporaryPassword(null);
        self::assertSame(PasswordRenewal::Temporary, $policy->reason($user));
    }

    public function testWarningAndRefresh(): void
    {
        $clock = new MockClock('2026-01-01 UTC');
        $settings = $this->createStub(SettingsManager::class);
        $settings->method('getSetting')->willReturn('false', 'true', '0', 'true', '0');
        $timing = new SessionTiming($settings, $clock);
        $request = new Request();
        self::assertFalse($timing->status($request)['enabled']);
        $session = new Session(new MockArraySessionStorage());
        $request->setSession($session);
        $session->start();
        $session->getMetadataBag()->stampNew(60);
        $first = $timing->status($request);
        self::assertSame(59, $first['warningSeconds']);
        self::assertSame($clock->now()->getTimestamp() + 60, $first['expiresAt']);
        $clock->sleep(10);
        $session->getMetadataBag()->stampNew(600);
        $second = $timing->status($request);
        self::assertSame(180, $second['warningSeconds']);
        self::assertSame($first['expiresAt'] + 550, $second['expiresAt']);
    }
}
