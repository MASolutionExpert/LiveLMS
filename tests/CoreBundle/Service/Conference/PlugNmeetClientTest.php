<?php

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Service\Conference;

use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class PlugNmeetClientTest extends TestCase
{
    public function testInvalidConfigurationNeverSendsCredentials(): void
    {
        $http = new MockHttpClient();
        foreach ([null, 'http://example.test', 'https://a@example.test', 'https://example.test/?x=1', 'https://example.test/admin'] as $origin) {
            $provider = new PlugNmeetClient($http, $origin, 'key', 'secret');
            self::assertNull($provider->joinUrl('room', 1, 'User', false));
        }
        self::assertSame(0, $http->getRequestsCount());
    }

    public function testInvalidOrRejectedTokensDoNotProduceALink(): void
    {
        foreach (['bad json', '{"status":false,"token":"invalid"}', '{"status":true}', '{"status":true,"token":" "}', '{"status":true,"token":42}'] as $body) {
            $provider = new PlugNmeetClient(new MockHttpClient(new MockResponse($body)), 'https://example.test', 'key', 'secret');
            self::assertNull($provider->joinUrl('room', 1, 'User', false));
        }
    }
}
