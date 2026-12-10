<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Tests\Purge;

use PersonalHub\Sdk\Purge\PurgeCommand;
use PersonalHub\Sdk\Purge\Purger;
use PersonalHub\Sdk\Purge\PurgeRunner;
use PersonalHub\Sdk\Purge\Retention;
use PersonalHub\Sdk\Symfony\PurgeDeleted;
use PersonalHub\Sdk\Symfony\PurgeDeletedHandler;
use PersonalHub\Sdk\Symfony\PurgeSchedule;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Tester\CommandTester;

final class PurgeTest extends TestCase
{
    /** @var list<string> cutoffs the purgers were given, as ATOM strings */
    private array $cutoffs = [];

    private function runner(): PurgeRunner
    {
        $purger = function (string $name, int $count): Purger {
            return new class ($name, $count, $this->cutoffs) implements Purger {
                /** @param list<string> $cutoffs */
                public function __construct(private readonly string $name, private readonly int $count, private array &$cutoffs)
                {
                }

                public function purge(\DateTimeImmutable $deletedBefore): int
                {
                    $this->cutoffs[] = $deletedBefore->format(\DateTimeInterface::ATOM);

                    return $this->count;
                }

                public function name(): string
                {
                    return $this->name;
                }
            };
        };
        $clock = new class implements ClockInterface {
            public function now(): \DateTimeImmutable
            {
                return new \DateTimeImmutable('2026-12-31T12:00:00+01:00');
            }
        };

        return new PurgeRunner([$purger('greetings', 2), $purger('photos', 0)], $clock, new NullLogger());
    }

    public function testEveryPurgerRunsWithTheRetentionCutoffInUtc(): void
    {
        self::assertSame(['greetings' => 2, 'photos' => 0], $this->runner()->run());
        self::assertSame(['2026-12-01T11:00:00+00:00', '2026-12-01T11:00:00+00:00'], $this->cutoffs);
        self::assertSame(30, Retention::DAYS);
    }

    public function testTheCommandReportsWhatWasPurged(): void
    {
        $tester = new CommandTester(new PurgeCommand($this->runner()));

        self::assertSame(0, $tester->execute([]));
        self::assertSame("Purged 2 greetings.\nPurged 0 photos.\n", $tester->getDisplay());
    }

    public function testTheDailyMessageRunsThePurgers(): void
    {
        (new PurgeDeletedHandler($this->runner()))(new PurgeDeleted());

        self::assertCount(2, $this->cutoffs);
        self::assertCount(1, (new PurgeSchedule())->getSchedule()->getRecurringMessages());
    }
}
