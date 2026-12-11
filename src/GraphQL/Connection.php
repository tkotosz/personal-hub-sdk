<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\GraphQL;

/**
 * Cursor pagination helpers: `list(first, after)` => { nodes, pageInfo, totalCount }.
 * A cursor is the base64 of the last node's id (UUIDv7, so ids sort by creation time).
 */
final class Connection
{
    public const int MAX_FIRST = 100;

    /**
     * @param list<array<string, mixed>> $rowsPlusOne up to $first + 1 rows, each with a UUID `id`; the extra one only signals a next page
     * @return array{nodes: list<array<string, mixed>>, pageInfo: array{hasNextPage: bool, endCursor: ?string}, totalCount: int}
     * @throws \InvalidArgumentException when the page's last row has no UUID `id`, as its cursor would never decode
     */
    public static function build(array $rowsPlusOne, int $first, int $totalCount): array
    {
        $nodes = array_slice($rowsPlusOne, 0, $first);
        $endCursor = null;
        if ($nodes !== []) {
            $lastId = $nodes[array_key_last($nodes)]['id'] ?? null;
            if (!is_string($lastId) || !self::isId($lastId)) {
                throw new \InvalidArgumentException('Cursor pagination needs a UUID "id" in every row, got ' . get_debug_type($lastId));
            }
            $endCursor = self::encodeCursor($lastId);
        }

        return [
            'nodes' => $nodes,
            'pageInfo' => [
                'hasNextPage' => count($rowsPlusOne) > $first,
                'endCursor' => $endCursor,
            ],
            'totalCount' => $totalCount,
        ];
    }

    public static function first(?int $first): int
    {
        return max(1, min($first ?? 20, self::MAX_FIRST));
    }

    public static function encodeCursor(string $id): string
    {
        return base64_encode($id);
    }

    /** The id in a cursor, or null when it is missing or not one of ours. */
    public static function decodeCursor(?string $cursor): ?string
    {
        if ($cursor === null) {
            return null;
        }
        $id = base64_decode($cursor, true);

        return is_string($id) && self::isId($id) ? $id : null;
    }

    private static function isId(string $id): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $id) === 1;
    }
}
