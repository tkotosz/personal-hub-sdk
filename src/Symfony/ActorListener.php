<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Symfony;

use PersonalHub\Sdk\Actor\Actor;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

/**
 * Symfony HttpKernel: the same as ActorMiddleware. Register onRequest (early: priority 1000) and
 * onTerminate as `kernel.event_listener`s for kernel.request and kernel.terminate.
 */
final class ActorListener
{
    public function __construct(private readonly Actor $actor)
    {
    }

    public function onRequest(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->actor->startRequest($event->getRequest()->headers->get(Actor::HEADER));
        }
    }

    public function onTerminate(TerminateEvent $event): void
    {
        $this->actor->endRequest();
    }
}
