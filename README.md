# tkotosz/personal-hub-sdk

What [personal-hub](https://github.com/tkotosz/personal-hub) services share by convention.
The general pieces live in their own packages:
[tkotosz/graphql-federation](https://github.com/tkotosz/graphql-federation) (the subgraph)
and [tkotosz/cloudevents-outbox](https://github.com/tkotosz/cloudevents-outbox) (events).

Every class works without Symfony; the `Symfony\` namespace holds the thin wiring for
Symfony services, and the console command is a Symfony Console command (as Turnout's are).

| Class | What |
|---|---|
| `GraphQL\Connection` | The platform's list shape: `{ nodes, pageInfo { hasNextPage, endCursor }, totalCount }`, cursors over UUIDv7 ids, `first` between 1 and 100. |
| `Correlation\CorrelationId` | The request's correlation id: from `x-correlation-id` when usable, otherwise new. |
| `Correlation\CorrelationIdMiddleware` | PSR-15: starts it, puts it into the response, ends it. |
| `Correlation\CorrelationIdExtension` | The id as every recorded event's `correlationid` (a cloudevents-outbox extension provider). |
| `Logging\LogContext` | Monolog processor: `service`, `correlationId` and the trace id on every log record. |
| `Purge\Purger`, `Purge\PurgeRunner`, `Purge\Retention` | Soft-deleted data is purged after 30 days; a service writes one `Purger` per kind of data. |
| `Purge\PurgeCommand` | `purge:deleted`, purging by hand. |
| `Symfony\CorrelationIdListener` | HttpKernel listener doing what the middleware does. |
| `Symfony\PurgeSchedule`, `Symfony\PurgeDeleted`, `Symfony\PurgeDeletedHandler` | Symfony Scheduler: purge daily at 03:00 UTC. |

Nothing registers itself: a service wires these in its own configuration (hello's
`config/services.yaml` is the example), so what runs is visible there.

## Checks

```sh
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
```

PHP 8.4 or later. Until tkotosz/cloudevents-outbox is on Packagist, Composer takes it from
`../../php-packages-project/cloudevents-outbox`.
