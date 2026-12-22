<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Actor;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** PSR-15: whoever sends the request acts while it is handled. */
final class ActorMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Actor $actor)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->actor->startRequest($request->getHeaderLine(Actor::HEADER) ?: null);
        try {
            return $handler->handle($request);
        } finally {
            $this->actor->endRequest();
        }
    }
}
