<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Connections;

use RuntimeException;

/**
 * The service gets no credential of the provider, and asking again will not help until the owner
 * acts on the Connections screen. `reason`: `not_needed` (the service's connections.yaml does not
 * list the provider), `not_granted`, `not_connected`, `failing` (the provider refused it: the owner
 * reconnects), `client_missing`, or `unauthorized` (the service's token is not one).
 */
final class NoCredential extends RuntimeException
{
    public function __construct(public readonly string $provider, public readonly string $reason)
    {
        parent::__construct("No $provider credential: $reason");
    }
}
