<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Symfony;

use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

/**
 * Symfony Scheduler: purge daily at 03:00 UTC. Register it as a schedule provider (the
 * `scheduler.schedule_provider` tag); the worker consumes the schedule's transport.
 */
final class PurgeSchedule implements ScheduleProviderInterface
{
    public function getSchedule(): Schedule
    {
        $first = new \DateTimeImmutable('today 03:00', new \DateTimeZone('UTC'));

        return (new Schedule())->add(RecurringMessage::every('1 day', new PurgeDeleted(), from: $first));
    }
}
