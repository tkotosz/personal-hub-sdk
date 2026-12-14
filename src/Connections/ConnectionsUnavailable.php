<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Connections;

use RuntimeException;
use Throwable;

/** connections, or the provider behind it, did not answer: try again later (a job's next round). */
final class ConnectionsUnavailable extends RuntimeException
{
    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
