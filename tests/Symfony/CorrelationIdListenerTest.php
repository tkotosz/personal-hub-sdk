<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Tests\Symfony;

use PersonalHub\Sdk\Correlation\CorrelationId;
use PersonalHub\Sdk\Symfony\CorrelationIdListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class CorrelationIdListenerTest extends TestCase
{
    public function testItStartsAnswersWithAndEndsTheId(): void
    {
        $kernel = $this->createStub(HttpKernelInterface::class);
        $correlationId = new CorrelationId();
        $listener = new CorrelationIdListener($correlationId);
        $request = new Request(server: ['HTTP_X_CORRELATION_ID' => 'from-the-gateway']);
        $response = new Response();

        $listener->onRequest(new RequestEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST));
        self::assertSame('from-the-gateway', $correlationId->current());
        $listener->onResponse(new ResponseEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, $response));
        self::assertSame('from-the-gateway', $response->headers->get(CorrelationId::HEADER));
        $listener->onTerminate(new TerminateEvent($kernel, $request, $response));
        self::assertNull($correlationId->current());
    }
}
