<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Symfony;

use PersonalHub\Sdk\Purge\PurgeRunner;

/** Messenger handler of PurgeDeleted (the `messenger.message_handler` tag): runs the purgers. */
final class PurgeDeletedHandler
{
    public function __construct(private readonly PurgeRunner $runner)
    {
    }

    public function __invoke(PurgeDeleted $message): void
    {
        $this->runner->run();
    }
}
