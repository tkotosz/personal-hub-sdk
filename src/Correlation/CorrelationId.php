<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Correlation;

/**
 * The correlation id of the request being handled: taken from its `x-correlation-id` header
 * when that holds a usable id, otherwise new. It goes into the response's header and every log
 * line (LogContext), and a service puts it on the events the request records, so they can be
 * found together.
 *
 * One object per process, filled at the start of each request (CorrelationIdMiddleware, or
 * Symfony\CorrelationIdListener).
 */
final class CorrelationId
{
    public const string HEADER = 'x-correlation-id';

    private ?string $current = null;

    /** The current request's id, or null outside a request (for example in a worker). */
    public function current(): ?string
    {
        return $this->current;
    }

    /**
     * Starts a request: keeps the incoming id when it is 1 to 128 letters, digits, `-`, `_` or
     * `.`, otherwise makes a new one (a random UUID).
     */
    public function start(?string $incoming): string
    {
        $this->current = $incoming !== null && preg_match('/^[A-Za-z0-9._-]{1,128}$/', $incoming) === 1
            ? $incoming
            : self::newId();

        return $this->current;
    }

    /** Ends a request, so a long-running process doesn't carry the id into the next one. */
    public function end(): void
    {
        $this->current = null;
    }

    private static function newId(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40); // version 4
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80); // RFC 9562 variant

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
