<?php
declare(strict_types=1);

namespace MonkeysLegion\Pagination\Tests\Unit;

use MonkeysLegion\Pagination\CursorPaginator;
use MonkeysLegion\Pagination\OffsetPaginator;
use MonkeysLegion\Pagination\PaginationResult;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Tests for PaginationResult.
 */
final class PaginationResultTest extends TestCase
{
    #[Test]
    public function to_array_wraps_in_data_by_default(): void
    {
        $p = new OffsetPaginator(['a', 'b'], total: 10, page: 1, perPage: 5);
        $result = new PaginationResult($p);
        $array = $result->toArray();

        self::assertArrayHasKey('data', $array);
        self::assertSame(['a', 'b'], $array['data']);
        self::assertArrayHasKey('meta', $array);
        self::assertSame(1, $array['meta']['current_page']);
    }

    #[Test]
    public function to_array_without_wrap(): void
    {
        $p = new OffsetPaginator(['a'], total: 1, page: 1, perPage: 10);
        $result = (new PaginationResult($p))->withWrap(null);
        $array = $result->toArray();

        self::assertSame(['a'], $array);
    }

    #[Test]
    public function to_array_custom_wrap_key(): void
    {
        $p = new OffsetPaginator(['x'], total: 1, page: 1, perPage: 10);
        $result = (new PaginationResult($p))->withWrap('items');
        $array = $result->toArray();

        self::assertArrayHasKey('items', $array);
        self::assertSame(['x'], $array['items']);
    }

    #[Test]
    public function with_meta_merges(): void
    {
        $p = new OffsetPaginator([], total: 0, page: 1, perPage: 10);
        $result = (new PaginationResult($p))->withMeta(['source' => 'api']);
        $array = $result->toArray();

        self::assertSame('api', $array['meta']['source']);
        // Original meta preserved
        self::assertArrayHasKey('current_page', $array['meta']);
    }

    #[Test]
    public function to_array_with_transformer(): void
    {
        $p = new OffsetPaginator([1, 2, 3], total: 3, page: 1, perPage: 10);
        $result = new PaginationResult($p);
        $array = $result->toArray(fn(int $n) => $n * 10);

        self::assertSame([10, 20, 30], $array['data']);
    }

    #[Test]
    public function to_json_produces_valid_json(): void
    {
        $p = new OffsetPaginator(['a'], total: 1, page: 1, perPage: 10);
        $result = new PaginationResult($p);
        $json = $result->toJson();

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['a'], $decoded['data']);
    }

    #[Test]
    public function to_json_with_transformer(): void
    {
        $p = new OffsetPaginator([1, 2], total: 2, page: 1, perPage: 10);
        $result = new PaginationResult($p);
        $json = $result->toJson(fn(int $n) => ['value' => $n]);

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['value' => 1], $decoded['data'][0]);
    }

    #[Test]
    public function works_with_cursor_paginator(): void
    {
        $p = new CursorPaginator(['a', 'b'], perPage: 10, nextCursor: 'abc');
        $result = new PaginationResult($p);
        $array = $result->toArray();

        self::assertSame(['a', 'b'], $array['data']);
        self::assertTrue($array['meta']['has_more']);
        self::assertSame('abc', $array['meta']['next_cursor']);
    }

    #[Test]
    public function get_paginator_returns_wrapped(): void
    {
        $p = new OffsetPaginator([], total: 0, page: 1, perPage: 10);
        $result = new PaginationResult($p);

        self::assertSame($p, $result->getPaginator());
    }

    #[Test]
    public function immutable_with_wrap(): void
    {
        $p = new OffsetPaginator([], total: 0, page: 1, perPage: 10);
        $result = new PaginationResult($p);
        $unwrapped = $result->withWrap(null);

        self::assertNotSame($result, $unwrapped);
        self::assertArrayHasKey('data', $result->toArray());
    }

    #[Test]
    public function immutable_with_meta(): void
    {
        $p = new OffsetPaginator([], total: 0, page: 1, perPage: 10);
        $result = new PaginationResult($p);
        $withMeta = $result->withMeta(['key' => 'val']);

        self::assertNotSame($result, $withMeta);
        self::assertArrayNotHasKey('key', $result->toArray()['meta']);
    }
}
