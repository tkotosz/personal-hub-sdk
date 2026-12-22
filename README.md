# tkotosz/personal-hub-sdk

[![License](https://poser.pugx.org/tkotosz/personal-hub-sdk/license)](https://packagist.org/packages/tkotosz/personal-hub-sdk)
[![Latest Stable Version](https://poser.pugx.org/tkotosz/personal-hub-sdk/version)](https://packagist.org/packages/tkotosz/personal-hub-sdk)
[![CI](https://github.com/tkotosz/personal-hub-sdk/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/personal-hub-sdk/actions/workflows/ci.yml)

What [personal-hub](https://github.com/tkotosz/personal-hub) services share by convention: the
list shape, purging soft-deleted data, the correlation id, who did it and the fields on every log
line. The general pieces live in their own packages:
[tkotosz/graphql-federation](https://github.com/tkotosz/graphql-federation) (the subgraph) and
[tkotosz/cloudevents-outbox](https://github.com/tkotosz/cloudevents-outbox) (events).

Every class works without Symfony; the `Symfony\` namespace holds the thin wiring for Symfony
services, and the console command is a Symfony Console command.

```sh
composer require tkotosz/personal-hub-sdk
```

PHP 8.4 or later.

## Usage

A list field asks the database for one row more than `first`; `Connection::build` keeps `first`
of them and uses the extra one only to tell that there is a next page. A service writes one
`Purger` per kind of soft-deletable data, and `PurgeRunner` runs them all with the retention
cutoff.

```php
<?php

use PersonalHub\Sdk\GraphQL\Connection;
use PersonalHub\Sdk\Purge\Purger;
use PersonalHub\Sdk\Purge\PurgeRunner;
use Psr\Clock\ClockInterface;
use Psr\Log\NullLogger;

$rows = [
    ['id' => '01a2610a-e35f-7ab4-b207-2f0511867197', 'message' => 'Hello'],
    ['id' => '01a2610b-2bac-7062-ad5d-b620591ff9dd', 'message' => 'Hi'],
    ['id' => '01a2610c-0d4e-7f21-9c3a-5e8b7d6f4a21', 'message' => 'Hey'],
];
$page = Connection::build($rows, Connection::first(2), totalCount: 3);

echo json_encode($page['pageInfo']), "\n";
// {"hasNextPage":true,"endCursor":"MDFhMjYxMGItMmJhYy03MDYyLWFkNWQtYjYyMDU5MWZmOWRk"}
echo Connection::decodeCursor($page['pageInfo']['endCursor']), "\n";
// 01a2610b-2bac-7062-ad5d-b620591ff9dd

final class GreetingPurger implements Purger
{
    public function purge(\DateTimeImmutable $deletedBefore): int
    {
        echo 'Deleting greetings deleted before ', $deletedBefore->format('Y-m-d H:i'), "\n";

        return 2; // the real one deletes them and records a `greeting.purged` event each
    }

    public function name(): string
    {
        return 'greetings';
    }
}

$clock = new class implements ClockInterface {
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-31 12:00', new \DateTimeZone('UTC'));
    }
};

print_r((new PurgeRunner([new GreetingPurger()], $clock, new NullLogger()))->run());
// Deleting greetings deleted before 2026-12-01 12:00
// Array
// (
//     [greetings] => 2
// )
```

## Outside credentials

A service that calls an outside service (Strava, an API with a key) gets its credential from
personal-hub's connections service (its `contract/connections.md`), never from its own database
or env file. `Connections` asks for it with the service's `SERVICE_TOKEN` and keeps it in memory
for at most 5 minutes (never past its expiry); give it an HTTP client without a logger.

```php
$connections = new Connections(HttpClient::create(), getenv('SERVICE_TOKEN'), $clock);
try {
    $strava = $connections->credential('strava');
    $http->request('PUT', $url, ['headers' => $strava->authorization(), 'json' => $changes]);
} catch (NoCredential $missing) {
    // the owner must act on the Connections screen: $missing->reason (not_granted, failing, …)
} catch (ConnectionsUnavailable) {
    // connections or the provider did not answer: try again in the next round
}
```

## What is in it

| Class | What |
|---|---|
| `GraphQL\Connection` | The platform's list shape: `{ nodes, pageInfo { hasNextPage, endCursor }, totalCount }`, cursors over UUIDv7 ids, `first` between 1 and 100. |
| `Correlation\CorrelationId` | The request's correlation id: from `x-correlation-id` when usable, otherwise new. |
| `Correlation\CorrelationIdMiddleware` | PSR-15: starts it, puts it into the response, ends it. |
| `Actor\Actor` | Who does what is being done now: the client named in `x-hub-client` (the admin app is `owner`), nobody when a request names none, `system` outside a request. |
| `Actor\ActorMiddleware` | PSR-15: whoever sends the request acts while it is handled. |
| `Actor\ActorExtension` | tkotosz/cloudevents-outbox: puts it on every recorded event as `actor`. |
| `Logging\LogContext` | Monolog processor: `service`, `correlationId` and the trace id on every log record. |
| `Purge\Purger`, `Purge\PurgeRunner`, `Purge\Retention` | Soft-deleted data is purged after 30 days; a service writes one `Purger` per kind of data. |
| `Purge\PurgeCommand` | `purge:deleted`, purging by hand. |
| `Symfony\CorrelationIdListener` | HttpKernel listener doing what the middleware does. |
| `Symfony\ActorListener` | HttpKernel listener doing what `ActorMiddleware` does. |
| `Symfony\PurgeSchedule`, `Symfony\PurgeDeleted`, `Symfony\PurgeDeletedHandler` | Symfony Scheduler: purge daily at 03:00 UTC. |

The platform's events carry the correlation id as their `correlationid` extension and who did it
as `actor`; how a service records events is its own choice. With tkotosz/cloudevents-outbox,
`ActorExtension` adds the actor, and an `ExtensionProvider` of the service returning
`CorrelationId::current()` the correlation id.

`symfony/http-kernel` (for the listeners), `tkotosz/cloudevents-outbox` (for `ActorExtension`) and
`symfony/scheduler` with `symfony/messenger` (for the schedule) are only suggested, so a service
that doesn't use them doesn't install them.

## In a Symfony service

Nothing registers itself: a service wires these in its own `config/services.yaml`, so what runs
is visible there. With autowiring on, `PurgeRunner` gets a PSR-20 clock and the PSR-3 logger,
and `LogContext` the service's name from a bound `$serviceName`.

```yaml
services:
    _defaults:
        autowire: true
        bind:
            string $serviceName: 'hello'

    # Every purger of the service runs in PurgeRunner.
    _instanceof:
        PersonalHub\Sdk\Purge\Purger:
            tags: [platform.purger]

    Psr\Clock\ClockInterface:
        class: Symfony\Component\Clock\Clock

    PersonalHub\Sdk\Correlation\CorrelationId: ~
    PersonalHub\Sdk\Symfony\CorrelationIdListener:
        tags:
            - { name: kernel.event_listener, event: kernel.request, method: onRequest, priority: 1000 }
            - { name: kernel.event_listener, event: kernel.response, method: onResponse }
            - { name: kernel.event_listener, event: kernel.terminate, method: onTerminate }
    PersonalHub\Sdk\Actor\Actor: ~
    PersonalHub\Sdk\Actor\ActorExtension: ~
    PersonalHub\Sdk\Symfony\ActorListener:
        tags:
            - { name: kernel.event_listener, event: kernel.request, method: onRequest, priority: 1000 }
            - { name: kernel.event_listener, event: kernel.terminate, method: onTerminate }
    PersonalHub\Sdk\Logging\LogContext:
        tags: [monolog.processor]
    PersonalHub\Sdk\Purge\PurgeRunner:
        arguments:
            $purgers: !tagged_iterator platform.purger
    PersonalHub\Sdk\Purge\PurgeCommand:
        tags: [console.command]
    PersonalHub\Sdk\Symfony\PurgeSchedule:
        tags: [{ scheduler.schedule_provider: { name: default } }]
    PersonalHub\Sdk\Symfony\PurgeDeletedHandler:
        tags: [messenger.message_handler]
```

## Checks

```sh
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
```
