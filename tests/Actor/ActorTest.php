<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Tests\Actor;

use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PersonalHub\Sdk\Actor\Actor;
use PersonalHub\Sdk\Actor\ActorExtension;
use PersonalHub\Sdk\Actor\ActorMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final class ActorTest extends TestCase
{
    public function testOutsideARequestItIsTheSystemOrWhoeverTheServiceNames(): void
    {
        self::assertSame('system', (new Actor())->current());
        self::assertSame('automations', (new Actor('automations'))->current());
    }

    #[DataProvider('clients')]
    public function testInARequestItIsTheClient(?string $client, ?string $expected): void
    {
        $actor = new Actor();
        $actor->startRequest($client);

        self::assertSame($expected, $actor->current());
    }

    /** @return iterable<string, array{?string, ?string}> */
    public static function clients(): iterable
    {
        yield 'the admin app is the owner' => ['admin-app', 'owner'];
        yield 'an agent is itself' => ['claude', 'claude'];
        yield 'a client the services never heard of is itself too' => ['some-agent-2', 'some-agent-2'];
        yield 'the longest name' => [str_repeat('a', 64), str_repeat('a', 64)];
        yield 'none named' => [null, null];
        yield 'an empty name' => ['', null];
        yield 'too long' => [str_repeat('a', 65), null];
        yield 'not a name' => ['Some One', null];
        yield 'a newline after it' => ["claude\n", null];
    }

    public function testTheMiddlewareNamesTheClientWhileTheRequestIsHandled(): void
    {
        $actor = new Actor();
        $seen = null;
        $handler = $this->handler(static function () use ($actor, &$seen): void {
            $seen = $actor->current();
        });

        (new ActorMiddleware($actor))->process(new ServerRequest('POST', '/', [Actor::HEADER => 'claude']), $handler);

        self::assertSame('claude', $seen);
        self::assertSame('system', $actor->current());
    }

    public function testAFailedRequestIsOverToo(): void
    {
        $actor = new Actor();
        $handler = $this->handler(static fn () => throw new RuntimeException('failed'));

        try {
            (new ActorMiddleware($actor))->process(new ServerRequest('POST', '/'), $handler);
            self::fail('the failure goes on');
        } catch (RuntimeException) {
            self::assertSame('system', $actor->current());
        }
    }

    public function testEventsNameTheActorOfTheMoment(): void
    {
        $actor = new Actor();
        $extension = new ActorExtension($actor);

        self::assertSame(['actor' => 'system'], $extension->extensions());
        $actor->startRequest('admin-app');
        self::assertSame(['actor' => 'owner'], $extension->extensions());
        $actor->startRequest(null);
        self::assertSame(['actor' => null], $extension->extensions());
    }

    private function handler(callable $whileHandling): RequestHandlerInterface
    {
        return new class ($whileHandling(...)) implements RequestHandlerInterface {
            public function __construct(private readonly \Closure $whileHandling)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                ($this->whileHandling)();

                return new Response();
            }
        };
    }
}
