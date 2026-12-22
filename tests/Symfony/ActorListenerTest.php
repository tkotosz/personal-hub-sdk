<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Tests\Symfony;

use PersonalHub\Sdk\Actor\Actor;
use PersonalHub\Sdk\Symfony\ActorListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ActorListenerTest extends TestCase
{
    public function testTheClientActsUntilTheRequestEnds(): void
    {
        $kernel = $this->createStub(HttpKernelInterface::class);
        $actor = new Actor();
        $listener = new ActorListener($actor);
        $request = new Request(server: ['HTTP_X_HUB_CLIENT' => 'claude']);

        $listener->onRequest(new RequestEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST));
        self::assertSame('claude', $actor->current());
        $listener->onRequest(new RequestEvent($kernel, new Request(), HttpKernelInterface::SUB_REQUEST));
        self::assertSame('claude', $actor->current());
        $listener->onTerminate(new TerminateEvent($kernel, $request, new Response()));
        self::assertSame('system', $actor->current());
    }
}
