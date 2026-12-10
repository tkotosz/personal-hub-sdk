<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Symfony;

use PersonalHub\Sdk\Correlation\CorrelationId;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

/**
 * Symfony HttpKernel: the same as CorrelationIdMiddleware. Register onRequest (early: priority
 * 1000), onResponse and onTerminate as `kernel.event_listener`s for kernel.request,
 * kernel.response and kernel.terminate.
 */
final class CorrelationIdListener
{
    public function __construct(private readonly CorrelationId $correlationId)
    {
    }

    public function onRequest(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->correlationId->start($event->getRequest()->headers->get(CorrelationId::HEADER));
        }
    }

    public function onResponse(ResponseEvent $event): void
    {
        $id = $this->correlationId->current();
        if ($event->isMainRequest() && $id !== null) {
            $event->getResponse()->headers->set(CorrelationId::HEADER, $id);
        }
    }

    public function onTerminate(TerminateEvent $event): void
    {
        $this->correlationId->end();
    }
}
