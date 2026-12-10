<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use OpenTelemetry\API\Trace\Span;
use PersonalHub\Sdk\Correlation\CorrelationId;

/**
 * Monolog processor: adds the service name, the correlation id and the current trace id to
 * every log record (Monolog's JSON formatter writes them under "extra").
 */
final class LogContext implements ProcessorInterface
{
    public function __construct(
        private readonly CorrelationId $correlationId,
        private readonly string $serviceName,
    ) {
    }

    public function __invoke(LogRecord $record): LogRecord
    {
        $spanContext = Span::getCurrent()->getContext();

        return $record->with(extra: array_filter([
            ...$record->extra,
            'service' => $this->serviceName,
            'correlationId' => $this->correlationId->current(),
            'traceId' => $spanContext->isValid() ? $spanContext->getTraceId() : null,
        ], static fn (mixed $value): bool => $value !== null));
    }
}
