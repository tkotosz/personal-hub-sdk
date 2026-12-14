<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Tests\Connections;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/** A clock the test moves by setting `now`. */
final class TestClock implements ClockInterface
{
    public function __construct(public DateTimeImmutable $now)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
