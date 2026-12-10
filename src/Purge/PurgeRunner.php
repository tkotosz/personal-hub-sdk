<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Purge;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/** Runs every Purger of the service with the retention cutoff: daily, and by hand. */
final class PurgeRunner
{
    /** @param iterable<Purger> $purgers */
    public function __construct(
        private readonly iterable $purgers,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** @return array<string, int> purged count per purger name */
    public function run(): array
    {
        $cutoff = Retention::cutoff($this->clock->now());
        $counts = [];
        foreach ($this->purgers as $purger) {
            $counts[$purger->name()] = $purger->purge($cutoff);
        }
        $this->logger->info('Purged items deleted before ' . $cutoff->format(\DateTimeInterface::ATOM), ['purged' => $counts]);

        return $counts;
    }
}
