<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Connections;

use DateTimeImmutable;

/**
 * A service's credential of a provider, as the connections service gives it (personal-hub
 * contract/connections.md): an access token (`oauth2`), or the field values (`fields`), with the
 * headers or query values to send when the provider's definition says how. Never store or log it.
 */
final readonly class Credential
{
    /**
     * @param list<string> $scopes
     * @param array<string, string> $fields
     * @param array<string, string> $headers
     * @param array<string, string> $query
     */
    public function __construct(
        public string $kind,
        public ?string $accessToken,
        public ?DateTimeImmutable $expiresAt,
        public array $scopes = [],
        public ?string $account = null,
        public array $fields = [],
        public array $headers = [],
        public array $query = [],
    ) {
    }

    /**
     * `Authorization: Bearer <token>` for an oauth2 credential, else the headers the provider's
     * definition gives.
     *
     * @return array<string, string>
     */
    public function authorization(): array
    {
        return $this->accessToken !== null ? ['Authorization' => "Bearer $this->accessToken"] : $this->headers;
    }
}
