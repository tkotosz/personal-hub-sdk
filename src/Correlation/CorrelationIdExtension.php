<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Correlation;

use Tkotosz\CloudEventsOutbox\ExtensionProvider;

/** The correlation id as the `correlationid` extension of every recorded event. */
final class CorrelationIdExtension implements ExtensionProvider
{
    public function __construct(private readonly CorrelationId $correlationId)
    {
    }

    public function extensions(): array
    {
        return ['correlationid' => $this->correlationId->current()];
    }
}
