<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Correlation;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** PSR-15: starts the correlation id for each request and puts it into the response. */
final class CorrelationIdMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly CorrelationId $correlationId)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $id = $this->correlationId->start($request->getHeaderLine(CorrelationId::HEADER) ?: null);
        try {
            return $handler->handle($request)->withHeader(CorrelationId::HEADER, $id);
        } finally {
            $this->correlationId->end();
        }
    }
}
