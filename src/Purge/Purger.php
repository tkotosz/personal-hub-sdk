<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Purge;

/**
 * Removes for good what was soft-deleted before the cutoff, recording a `*.purged` event per
 * item. A service has one per kind of soft-deletable data; PurgeRunner runs them all.
 */
interface Purger
{
    /** @return int how many items were purged */
    public function purge(\DateTimeImmutable $deletedBefore): int;

    /** What is purged, for logs and the command output ("greetings"). */
    public function name(): string;
}
