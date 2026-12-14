<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Tests\Connections;

use DateTimeImmutable;
use PersonalHub\Sdk\Connections\Connections;
use PersonalHub\Sdk\Connections\ConnectionsUnavailable;
use PersonalHub\Sdk\Connections\NoCredential;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ConnectionsTest extends TestCase
{
    public function testTheCredentialIsAskedWithTheServicesTokenAndKeptFiveMinutes(): void
    {
        $clock = self::clock('2026-12-14T10:00:00Z');
        $asked = [];
        $connections = new Connections(new MockHttpClient(static function (string $method, string $url, array $options) use (&$asked): MockResponse {
            $headers = $options['normalized_headers'] ?? [];
            $authorization = is_array($headers) && is_array($headers['authorization'] ?? null) ? $headers['authorization'] : [];
            $asked[] = [$method, $url, $authorization[0] ?? ''];

            return new MockResponse((string) json_encode([
                'kind' => 'oauth2',
                'accessToken' => 'a' . count($asked),
                'expiresAt' => '2026-12-14T16:00:00.000Z',
                'scopes' => ['read'],
                'account' => 'Alex',
            ]));
        }), 'activities.signature', $clock);

        $first = $connections->credential('strava');
        self::assertSame('a1', $first->accessToken);
        self::assertSame(['Authorization' => 'Bearer a1'], $first->authorization());
        self::assertSame(['read'], $first->scopes);
        self::assertSame('2026-12-14T16:00:00', $first->expiresAt?->format('Y-m-d\TH:i:s'));
        self::assertSame([['GET', 'http://connections:8080/connections/strava/credential', 'Authorization: Bearer activities.signature']], $asked);

        $clock->now = $clock->now->modify('+4 minutes');
        self::assertSame('a1', $connections->credential('strava')->accessToken);
        $clock->now = $clock->now->modify('+2 minutes');
        self::assertSame('a2', $connections->credential('strava')->accessToken);
        self::assertCount(2, $asked);
    }

    public function testATokenIsNotKeptPastItsExpiry(): void
    {
        $clock = self::clock('2026-12-14T10:00:00Z');
        $count = 0;
        $connections = new Connections(new MockHttpClient(static function () use (&$count): MockResponse {
            ++$count;

            return new MockResponse((string) json_encode(['kind' => 'oauth2', 'accessToken' => "a$count", 'expiresAt' => '2026-12-14T10:01:00.000Z']));
        }), 't', $clock);

        $connections->credential('strava');
        $clock->now = $clock->now->modify('+90 seconds');
        self::assertSame('a2', $connections->credential('strava')->accessToken);
    }

    public function testFieldsComeWithTheirHeaders(): void
    {
        $connections = new Connections(new MockHttpClient(new MockResponse((string) json_encode([
            'kind' => 'fields',
            'fields' => ['token' => 't0k3n'],
            'expiresAt' => null,
            'headers' => ['Authorization' => 'Bearer t0k3n'],
        ]))), 't', self::clock('2026-12-14T10:00:00Z'));

        $credential = $connections->credential('foobar');
        self::assertNull($credential->accessToken);
        self::assertSame(['token' => 't0k3n'], $credential->fields);
        self::assertSame(['Authorization' => 'Bearer t0k3n'], $credential->authorization());
    }

    public function testARefusalNamesItsReason(): void
    {
        $connections = new Connections(new MockHttpClient(new MockResponse('{"error":"not_granted"}', ['http_code' => 409])), 't', self::clock('2026-12-14T10:00:00Z'));

        try {
            $connections->credential('strava');
            self::fail('no refusal');
        } catch (NoCredential $refusal) {
            self::assertSame('not_granted', $refusal->reason);
            self::assertSame('strava', $refusal->provider);
        }
    }

    public function testAnOutageIsTryLater(): void
    {
        $clock = self::clock('2026-12-14T10:00:00Z');
        $this->expectException(ConnectionsUnavailable::class);
        new Connections(new MockHttpClient(new MockResponse('{"error":"provider_unavailable"}', ['http_code' => 503])), 't', $clock)->credential('strava');
    }

    public function testNoConnectionIsTryLater(): void
    {
        $this->expectException(ConnectionsUnavailable::class);
        new Connections(new MockHttpClient(new MockResponse('', ['error' => 'no route'])), 't', self::clock('2026-12-14T10:00:00Z'))->credential('strava');
    }

    private static function clock(string $now): TestClock
    {
        return new TestClock(new DateTimeImmutable($now));
    }
}
