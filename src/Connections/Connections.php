<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Connections;

use DateTimeImmutable;
use DateTimeZone;
use JsonException;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Asks the connections service for this service's credential of a provider (personal-hub
 * contract/connections.md), with the service's `SERVICE_TOKEN`. A credential is kept in memory
 * only, for at most 5 minutes and never past its expiry, so a revoked grant takes effect within
 * 5 minutes; nothing is written anywhere. Give it an HTTP client without a logger.
 */
final class Connections
{
    public const int KEEP_SECONDS = 300;

    /** @var array<string, array{Credential, DateTimeImmutable}> */
    private array $kept = [];

    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly string $serviceToken,
        private readonly ClockInterface $clock,
        private readonly string $baseUrl = 'http://connections:8080',
    ) {
    }

    /**
     * @throws NoCredential the owner must act first (connect, grant, reconnect)
     * @throws ConnectionsUnavailable connections or the provider did not answer: try later
     */
    public function credential(string $provider): Credential
    {
        $now = $this->clock->now();
        [$credential, $until] = $this->kept[$provider] ?? [null, $now];
        if ($credential !== null && $until > $now) {
            return $credential;
        }
        unset($this->kept[$provider]);
        $credential = $this->ask($provider);
        $until = $now->modify('+' . self::KEEP_SECONDS . ' seconds');
        if ($credential->expiresAt !== null && $credential->expiresAt < $until) {
            $until = $credential->expiresAt;
        }
        $this->kept[$provider] = [$credential, $until];

        return $credential;
    }

    /** Forgets what is kept: after the provider refused a token, ask anew. */
    public function forget(string $provider): void
    {
        unset($this->kept[$provider]);
    }

    private function ask(string $provider): Credential
    {
        try {
            $response = $this->http->request('GET', rtrim($this->baseUrl, '/') . '/connections/' . rawurlencode($provider) . '/credential', [
                'headers' => ['Authorization' => "Bearer $this->serviceToken", 'Accept' => 'application/json'],
                'timeout' => 20,
            ]);
            $status = $response->getStatusCode();
            $body = json_decode($response->getContent(false), true, 16, JSON_THROW_ON_ERROR);
        } catch (ExceptionInterface | JsonException $exception) {
            throw new ConnectionsUnavailable("connections did not answer for $provider", $exception);
        }
        $data = is_array($body) ? $body : [];
        $error = is_string($data['error'] ?? null) ? $data['error'] : 'unexpected';
        if ($status === 401) {
            throw new NoCredential($provider, 'unauthorized');
        }
        if ($status === 403 || $status === 409) {
            throw new NoCredential($provider, $error);
        }
        if ($status !== 200) {
            throw new ConnectionsUnavailable("connections answered $status for $provider ($error)");
        }

        return new Credential(
            is_string($data['kind'] ?? null) ? $data['kind'] : 'oauth2',
            is_string($data['accessToken'] ?? null) ? $data['accessToken'] : null,
            self::time($data['expiresAt'] ?? null),
            self::strings($data['scopes'] ?? null),
            is_string($data['account'] ?? null) ? $data['account'] : null,
            self::map($data['fields'] ?? null),
            self::map($data['headers'] ?? null),
            self::map($data['query'] ?? null),
        );
    }

    private static function time(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }
        $time = DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s.v\Z', $value, new DateTimeZone('UTC'));

        return $time === false ? null : $time;
    }

    /** @return list<string> */
    private static function strings(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }

    /** @return array<string, string> */
    private static function map(mixed $value): array
    {
        $map = [];
        foreach (is_array($value) ? $value : [] as $key => $item) {
            if (is_string($key) && is_string($item)) {
                $map[$key] = $item;
            }
        }

        return $map;
    }
}
