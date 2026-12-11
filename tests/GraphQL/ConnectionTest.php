<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Tests\GraphQL;

use PersonalHub\Sdk\GraphQL\Connection;
use PHPUnit\Framework\TestCase;

final class ConnectionTest extends TestCase
{
    private const string ID_1 = '01a2610a-e35f-7ab4-b207-2f0511867197';
    private const string ID_2 = '01a2610b-2bac-7062-ad5d-b620591ff9dd';

    public function testTheExtraRowOnlySignalsANextPage(): void
    {
        $page = Connection::build([['id' => self::ID_1], ['id' => self::ID_2]], 1, 5);

        self::assertSame([['id' => self::ID_1]], $page['nodes']);
        self::assertSame(['hasNextPage' => true, 'endCursor' => base64_encode(self::ID_1)], $page['pageInfo']);
        self::assertSame(5, $page['totalCount']);
    }

    public function testAnEmptyPageHasNoCursor(): void
    {
        self::assertSame(['nodes' => [], 'pageInfo' => ['hasNextPage' => false, 'endCursor' => null], 'totalCount' => 0], Connection::build([], 20, 0));
    }

    public function testFirstIsKeptBetweenOneAndTheMaximum(): void
    {
        self::assertSame(20, Connection::first(null));
        self::assertSame(1, Connection::first(0));
        self::assertSame(Connection::MAX_FIRST, Connection::first(1000));
    }

    public function testCursorsRoundTripAndForeignOnesAreIgnored(): void
    {
        self::assertSame(self::ID_1, Connection::decodeCursor(Connection::encodeCursor(self::ID_1)));
        self::assertNull(Connection::decodeCursor(base64_encode('not an id')));
        self::assertNull(Connection::decodeCursor('%%%'));
        self::assertNull(Connection::decodeCursor(null));
    }

    public function testAPageWhoseLastRowHasNoUuidIdFailsInsteadOfGivingACursorThatNeverDecodes(): void
    {
        foreach ([[['id' => 7]], [['id' => 'seven']], [['name' => 'no id']]] as $rows) {
            try {
                Connection::build($rows, 20, 1);
                self::fail('no exception for ' . json_encode($rows));
            } catch (\InvalidArgumentException $e) {
                self::assertStringContainsString('UUID "id"', $e->getMessage());
            }
        }
    }
}
