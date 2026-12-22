<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Actor;

/**
 * Who does what is being done now (personal-hub's contract/events.md, "Who did it").
 *
 * In a request it is the client the platform names in the `x-hub-client` header: the admin app
 * is the owner, any other client is itself (`claude`, `automations`). A request that names none
 * has no actor. Outside a request (a worker, a schedule, a command) it is the system.
 *
 * One object per process, filled at the start of each request (ActorMiddleware, or
 * Symfony\ActorListener).
 */
final class Actor
{
    public const string HEADER = 'x-hub-client';
    public const string OWNER = 'owner';
    public const string SYSTEM = 'system';

    private const string ADMIN_APP = 'admin-app';

    private ?string $current;

    /** @param string $background who works outside a request */
    public function __construct(private readonly string $background = self::SYSTEM)
    {
        $this->current = $background;
    }

    /** Who acts now, or null in a request that names nobody. */
    public function current(): ?string
    {
        return $this->current;
    }

    /** Starts a request from this client; an unusable name (not lower-case words with `-`) counts as none. */
    public function startRequest(?string $client): void
    {
        $this->current = match (true) {
            $client === self::ADMIN_APP => self::OWNER,
            $client !== null && preg_match('/\A[a-z][a-z0-9-]{0,63}\z/', $client) === 1 => $client,
            default => null,
        };
    }

    /** Ends a request, so a long-running process doesn't carry its client on. */
    public function endRequest(): void
    {
        $this->current = $this->background;
    }
}
