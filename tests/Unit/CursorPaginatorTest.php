<?php
declare(strict_types=1);

namespace MonkeysLegion\Pagination\Tests\Unit;

use MonkeysLegion\Pagination\CursorPaginator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Tests for CursorPaginator.
 */
final class CursorPaginatorTest extends TestCase
{
    // ── Property hooks ─────────────────────────────────────────

    #[Test]
    public function has_more_when_next_cursor_set(): void
    {
        $p = new CursorPaginator(['a'], perPage: 10, nextCursor: 'abc');
        self::assertTrue($p->hasMorePages);
        self::assertTrue($p->hasMore());
    }

    #[Test]
    public function no_more_when_next_cursor_null(): void
    {
        $p = new CursorPaginator(['a'], perPage: 10);
        self::assertFalse($p->hasMorePages);
    }

    #[Test]
    public function has_previous_when_set(): void
    {
        $p = new CursorPaginator([], perPage: 10, previousCursor: 'xyz');
        self::assertTrue($p->hasPreviousPage);
    }

    #[Test]
    public function no_previous_on_first(): void
    {
        $p = new CursorPaginator([], perPage: 10);
        self::assertFalse($p->hasPreviousPage);
    }

    #[Test]
    public function is_first_page_when_no_cursor(): void
    {
        $p = new CursorPaginator([], perPage: 10);
        self::assertTrue($p->isFirstPage);
    }

    #[Test]
    public function not_first_page_with_cursor(): void
    {
        $p = new CursorPaginator([], perPage: 10, cursor: 'page2');
        self::assertFalse($p->isFirstPage);
    }

    // ── Interface methods ──────────────────────────────────────

    #[Test]
    public function total_is_null(): void
    {
        $p = new CursorPaginator([], perPage: 10);
        self::assertNull($p->total());
    }

    #[Test]
    public function items_returns_list(): void
    {
        $p = new CursorPaginator(['a', 'b', 'c'], perPage: 10);
        self::assertSame(['a', 'b', 'c'], $p->items());
    }

    #[Test]
    public function count_returns_item_count(): void
    {
        $p = new CursorPaginator(['a', 'b'], perPage: 10);
        self::assertSame(2, $p->count());
    }

    // ── Metadata ───────────────────────────────────────────────

    #[Test]
    public function to_meta_includes_cursor_data(): void
    {
        $p = new CursorPaginator(
            ['x'],
            perPage: 25,
            cursor: 'cur1',
            nextCursor: 'next1',
            previousCursor: 'prev1',
        );
        $meta = $p->toMeta();

        self::assertSame(25, $meta['per_page']);
        self::assertTrue($meta['has_more']);
        self::assertSame('cur1', $meta['cursor']);
        self::assertSame('next1', $meta['next_cursor']);
        self::assertSame('prev1', $meta['previous_cursor']);
    }

    #[Test]
    public function to_meta_omits_null_cursors(): void
    {
        $p = new CursorPaginator([], perPage: 10);
        $meta = $p->toMeta();

        self::assertArrayNotHasKey('cursor', $meta);
        self::assertArrayNotHasKey('next_cursor', $meta);
        self::assertArrayNotHasKey('previous_cursor', $meta);
    }

    // ── RFC 8288 Links ─────────────────────────────────────────

    #[Test]
    public function to_links_has_next_when_cursor(): void
    {
        $p = new CursorPaginator([], perPage: 10, nextCursor: 'abc');
        $links = $p->toLinks('/api/users');

        self::assertArrayHasKey('next', $links);
        self::assertStringContainsString('cursor=abc', $links['next']);
    }

    #[Test]
    public function to_links_has_prev_when_cursor(): void
    {
        $p = new CursorPaginator([], perPage: 10, previousCursor: 'xyz');
        $links = $p->toLinks('/api/users');

        self::assertArrayHasKey('prev', $links);
        self::assertStringContainsString('cursor=xyz', $links['prev']);
        self::assertStringContainsString('direction=prev', $links['prev']);
    }

    #[Test]
    public function to_links_empty_when_single_page(): void
    {
        $p = new CursorPaginator([], perPage: 10);
        $links = $p->toLinks('/api/users');

        self::assertEmpty($links);
    }

    #[Test]
    public function to_link_header_format(): void
    {
        $p = new CursorPaginator([], perPage: 10, nextCursor: 'n', previousCursor: 'p');
        $header = $p->toLinkHeader('/api/users');

        self::assertStringContainsString('rel="next"', $header);
        self::assertStringContainsString('rel="prev"', $header);
    }

    #[Test]
    public function to_link_header_empty_when_no_links(): void
    {
        $p = new CursorPaginator([], perPage: 10);
        self::assertSame('', $p->toLinkHeader('/api/users'));
    }

    // ── JSON:API Links ─────────────────────────────────────────

    #[Test]
    public function json_api_links_self_on_first_page(): void
    {
        $p = new CursorPaginator([], perPage: 10);
        $links = $p->toJsonApiLinks('/api/users');

        self::assertArrayHasKey('self', $links);
        self::assertStringContainsString('page[size]=10', $links['self']);
        self::assertStringNotContainsString('page[after]', $links['self']);
    }

    #[Test]
    public function json_api_links_self_with_cursor(): void
    {
        $p = new CursorPaginator([], perPage: 10, cursor: 'abc');
        $links = $p->toJsonApiLinks('/api/users');

        self::assertStringContainsString('page[after]=abc', $links['self']);
    }

    #[Test]
    public function json_api_links_next_null_when_none(): void
    {
        $p = new CursorPaginator([], perPage: 10);
        $links = $p->toJsonApiLinks('/api/users');

        self::assertNull($links['next']);
    }

    #[Test]
    public function json_api_links_prev_null_when_none(): void
    {
        $p = new CursorPaginator([], perPage: 10);
        $links = $p->toJsonApiLinks('/api/users');

        self::assertNull($links['prev']);
    }

    // ── Cursor Accessors ───────────────────────────────────────

    #[Test]
    public function get_cursor_returns_value(): void
    {
        $p = new CursorPaginator([], perPage: 10, cursor: 'abc');
        self::assertSame('abc', $p->getCursor());
    }

    #[Test]
    public function get_next_cursor(): void
    {
        $p = new CursorPaginator([], perPage: 10, nextCursor: 'next');
        self::assertSame('next', $p->getNextCursor());
    }

    #[Test]
    public function get_previous_cursor(): void
    {
        $p = new CursorPaginator([], perPage: 10, previousCursor: 'prev');
        self::assertSame('prev', $p->getPreviousCursor());
    }

    // ── Iterable input ─────────────────────────────────────────

    #[Test]
    public function accepts_iterable_input(): void
    {
        $gen = (function () {
            yield 'a';
            yield 'b';
        })();

        $p = new CursorPaginator($gen, perPage: 5);
        self::assertSame(['a', 'b'], $p->items());
    }
}
