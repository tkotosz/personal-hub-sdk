<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Actor;

use Tkotosz\CloudEventsOutbox\ExtensionProvider;

/** tkotosz/cloudevents-outbox: who did it on every recorded event (`actor`), left out when nobody is named. */
final class ActorExtension implements ExtensionProvider
{
    public function __construct(private readonly Actor $actor)
    {
    }

    public function extensions(): array
    {
        return ['actor' => $this->actor->current()];
    }
}
