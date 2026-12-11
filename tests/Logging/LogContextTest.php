<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Tests\Logging;

use Monolog\Level;
use Monolog\LogRecord;
use OpenTelemetry\API\Trace\Span;
use OpenTelemetry\API\Trace\SpanContext;
use OpenTelemetry\API\Trace\TraceFlags;
use PersonalHub\Sdk\Correlation\CorrelationId;
use PersonalHub\Sdk\Logging\LogContext;
use PHPUnit\Framework\TestCase;

final class LogContextTest extends TestCase
{
    private static function record(): LogRecord
    {
        return new LogRecord(new \DateTimeImmutable(), 'app', Level::Info, 'hello', extra: ['kept' => true]);
    }

    public function testTheServiceAlwaysAndTheRestWhenKnown(): void
    {
        $processor = new LogContext(new CorrelationId(), 'hello');

        self::assertSame(['kept' => true, 'service' => 'hello'], $processor(self::record())->extra);
    }

    public function testTheCorrelationIdAndTheTraceId(): void
    {
        $correlationId = new CorrelationId();
        $correlationId->start('abc');
        $scope = Span::wrap(SpanContext::create('0af7651916cd43dd8448eb211c80319c', 'b7ad6b7169203331', TraceFlags::SAMPLED))->activate();
        try {
            $extra = (new LogContext($correlationId, 'hello'))(self::record())->extra;
        } finally {
            $scope->detach();
        }

        self::assertSame(['kept' => true, 'service' => 'hello', 'correlationId' => 'abc', 'traceId' => '0af7651916cd43dd8448eb211c80319c'], $extra);
    }

    public function testWhatTheRecordAlreadyCarriesIsLeftAsItIs(): void
    {
        $record = new LogRecord(new \DateTimeImmutable(), 'app', Level::Info, 'hello', extra: ['empty' => null]);

        self::assertSame(['empty' => null, 'service' => 'hello'], (new LogContext(new CorrelationId(), 'hello'))($record)->extra);
    }
}
