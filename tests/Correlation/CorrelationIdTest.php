<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Tests\Correlation;

use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PersonalHub\Sdk\Correlation\CorrelationId;
use PersonalHub\Sdk\Correlation\CorrelationIdExtension;
use PersonalHub\Sdk\Correlation\CorrelationIdMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class CorrelationIdTest extends TestCase
{
    public function testAUsableIncomingIdIsKept(): void
    {
        $correlationId = new CorrelationId();

        self::assertSame('abc-123_x.y', $correlationId->start('abc-123_x.y'));
        self::assertSame('abc-123_x.y', $correlationId->current());
    }

    public function testAMissingOrUnusableIdIsReplacedByANewOne(): void
    {
        $correlationId = new CorrelationId();
        $uuid = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

        self::assertMatchesRegularExpression($uuid, $correlationId->start(null));
        self::assertMatchesRegularExpression($uuid, $correlationId->start("bad id\nwith a newline"));
        self::assertMatchesRegularExpression($uuid, $correlationId->start(str_repeat('a', 129)));
    }

    public function testTheMiddlewareStartsTheIdAnswersWithItAndEndsIt(): void
    {
        $correlationId = new CorrelationId();
        $seen = null;
        $handler = new class ($correlationId, $seen) implements RequestHandlerInterface {
            public function __construct(private readonly CorrelationId $correlationId, public ?string &$seen)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->seen = $this->correlationId->current();

                return new Response();
            }
        };

        $response = (new CorrelationIdMiddleware($correlationId))->process(new ServerRequest('GET', '/', [CorrelationId::HEADER => 'from-the-gateway']), $handler);

        self::assertSame('from-the-gateway', $seen);
        self::assertSame('from-the-gateway', $response->getHeaderLine(CorrelationId::HEADER));
        self::assertNull($correlationId->current());
    }

    public function testRecordedEventsCarryIt(): void
    {
        $correlationId = new CorrelationId();
        $extension = new CorrelationIdExtension($correlationId);
        self::assertSame(['correlationid' => null], $extension->extensions());

        $correlationId->start('abc');

        self::assertSame(['correlationid' => 'abc'], $extension->extensions());
    }
}
