<?php

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Installer;

use LiveLMS\CoreBundle\Installer\InstallerDomain;
use PHPUnit\Framework\TestCase;

final class InstallerDomainTest extends TestCase
{
    public function testDomainValidationAndExactApproval(): void
    {
        self::assertSame('learn.example.org', InstallerDomain::normalize(' Learn.Example.ORG '));
        foreach (['', '127.0.0.1', 'localhost', 'https://school.org', 'school.org:443', 'foo.internal', 'x.test', 'user@school.org', 'school.org/', '*.school.org', 'a..org', '-school.org', "x.org\nadmin off", str_repeat('a', 64).'.net'] as $input) {
            self::assertNull(InstallerDomain::normalize($input));
        }
        $cfg = ['domain' => 'learn.example.org'];
        self::assertTrue(InstallerDomain::authorized('learn.example.org', $cfg));
        self::assertFalse(InstallerDomain::authorized('learn.example.org.attacker.org', $cfg));
        self::assertFalse(InstallerDomain::authorized('learn.example.org', []));
    }
    public function testDirectRecordsOnly(): void
    {
        $ip = '192.0.2.1';
        $a = ['type' => 'A', 'ip' => $ip];
        self::assertTrue(InstallerDomain::matchesDns($ip, [$a]));
        self::assertFalse(InstallerDomain::matchesDns($ip, []));
        self::assertFalse(InstallerDomain::matchesDns($ip, [$a, ['type' => 'A', 'ip' => '192.0.2.2']]));
        self::assertFalse(InstallerDomain::matchesDns($ip, [$a, ['type' => 'AAAA']]));
        self::assertFalse(InstallerDomain::matchesDns($ip, [$a, ['type' => 'CNAME']]));
    }
    public function testOnlyLocalHttpsProxyForBoundHost(): void
    {
        $server = ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'learn.example.org', 'HTTP_X_FORWARDED_PROTO' => 'https'];
        self::assertTrue(InstallerDomain::proxied($server, 'learn.example.org'));
        self::assertFalse(InstallerDomain::proxied($server, 'other.example.org'));
        self::assertFalse(InstallerDomain::proxied(['REMOTE_ADDR' => '192.0.2.10'] + $server, 'learn.example.org'));
        self::assertFalse(InstallerDomain::proxied(['HTTP_X_FORWARDED_PROTO' => 'http'] + $server, 'learn.example.org'));
    }
}
