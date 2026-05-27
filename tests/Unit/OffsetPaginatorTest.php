<?php
declare(strict_types=1);

namespace MonkeysLegion\Pagination\Tests\Unit;

use MonkeysLegion\Pagination\OffsetPaginator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Tests for OffsetPaginator.
 */
final class OffsetPaginatorTest extends TestCase
{
    // ── Property hooks ─────────────────────────────────────────

    #[Test]
    public function last_page_computed_correctly(): void
    {
        $p = new OffsetPaginator(['a', 'b'], total: 50, page: 1, perPage: 10);
        self::assertSame(5, $p->lastPage);
    }

    #[Test]
    public function last_page_rounds_up(): void
    {
        $p = new OffsetPaginator([], total: 51, page: 1, perPage: 10);
        self::assertSame(6, $p->lastPage);
    }

    #[Test]
    public function has_more_pages_true_on_middle_page(): void
    {
        $p = new OffsetPaginator(['x'], total: 30, page: 2, perPage: 10);
        self::assertTrue($p->hasMorePages);
    }

    #[Test]
    public function has_more_pages_false_on_last(): void
    {
        $p = new OffsetPaginator(['x'], total: 30, page: 3, perPage: 10);
        self::assertFalse($p->hasMorePages);
    }

    #[Test]
    public function has_previous_page_on_page_two(): void
    {
        $p = new OffsetPaginator([], total: 20, page: 2, perPage: 10);
        self::assertTrue($p->hasPreviousPage);
    }

    #[Test]
    public function no_previous_page_on_first(): void
    {
        $p = new OffsetPaginator([], total: 20, page: 1, perPage: 10);
        self::assertFalse($p->hasPreviousPage);
    }

    #[Test]
    public function from_to_indices(): void
    {
        $p = new OffsetPaginator(['a', 'b', 'c'], total: 30, page: 2, perPage: 10);
        self::assertSame(11, $p->from);
        self::assertSame(13, $p->to);
    }

    #[Test]
    public function from_to_zero_when_empty(): void
    {
        $p = new OffsetPaginator([], total: 0, page: 1, perPage: 10);
        self::assertSame(0, $p->from);
        self::assertSame(0, $p->to);
    }

    #[Test]
    public function current_page_hook(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 3, perPage: 10);
        self::assertSame(3, $p->currentPage);
    }

    // ── Interface methods ──────────────────────────────────────

    #[Test]
    public function items_returns_list(): void
    {
        $p = new OffsetPaginator(['a', 'b'], total: 10, page: 1, perPage: 5);
        self::assertSame(['a', 'b'], $p->items());
    }

    #[Test]
    public function per_page_returns_configured(): void
    {
        $p = new OffsetPaginator([], total: 10, page: 1, perPage: 25);
        self::assertSame(25, $p->perPage());
    }

    #[Test]
    public function total_returns_count(): void
    {
        $p = new OffsetPaginator([], total: 150, page: 1, perPage: 10);
        self::assertSame(150, $p->total());
    }

    #[Test]
    public function count_returns_item_count(): void
    {
        $p = new OffsetPaginator(['a', 'b', 'c'], total: 50, page: 1, perPage: 10);
        self::assertSame(3, $p->count());
    }

    // ── Metadata ───────────────────────────────────────────────

    #[Test]
    public function to_meta_contains_all_keys(): void
    {
        $p = new OffsetPaginator(['x'], total: 100, page: 3, perPage: 10);
        $meta = $p->toMeta();

        self::assertSame(3, $meta['current_page']);
        self::assertSame(10, $meta['last_page']);
        self::assertSame(10, $meta['per_page']);
        self::assertSame(100, $meta['total']);
        self::assertSame(21, $meta['from']);
        self::assertSame(21, $meta['to']);
        self::assertTrue($meta['has_more']);
    }

    // ── RFC 8288 Links ─────────────────────────────────────────

    #[Test]
    public function to_links_has_first_last(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 1, perPage: 10);
        $links = $p->toLinks('/api/users');

        self::assertArrayHasKey('first', $links);
        self::assertArrayHasKey('last', $links);
        self::assertStringContainsString('page=1', $links['first']);
        self::assertStringContainsString('page=5', $links['last']);
    }

    #[Test]
    public function to_links_has_next_when_not_last(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 2, perPage: 10);
        $links = $p->toLinks('/api/users');

        self::assertArrayHasKey('next', $links);
        self::assertStringContainsString('page=3', $links['next']);
    }

    #[Test]
    public function to_links_no_next_on_last_page(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 5, perPage: 10);
        $links = $p->toLinks('/api/users');

        self::assertArrayNotHasKey('next', $links);
    }

    #[Test]
    public function to_links_has_prev_when_not_first(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 3, perPage: 10);
        $links = $p->toLinks('/api/users');

        self::assertArrayHasKey('prev', $links);
        self::assertStringContainsString('page=2', $links['prev']);
    }

    #[Test]
    public function to_links_no_prev_on_first_page(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 1, perPage: 10);
        $links = $p->toLinks('/api/users');

        self::assertArrayNotHasKey('prev', $links);
    }

    #[Test]
    public function to_link_header_format(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 2, perPage: 10);
        $header = $p->toLinkHeader('/api/users');

        self::assertStringContainsString('rel="first"', $header);
        self::assertStringContainsString('rel="last"', $header);
        self::assertStringContainsString('rel="prev"', $header);
        self::assertStringContainsString('rel="next"', $header);
    }

    #[Test]
    public function to_links_handles_existing_query_string(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 1, perPage: 10);
        $links = $p->toLinks('/api/users?filter=active');

        self::assertStringContainsString('filter=active&page=', $links['first']);
    }

    // ── JSON:API Links ─────────────────────────────────────────

    #[Test]
    public function json_api_links_has_self(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 2, perPage: 10);
        $links = $p->toJsonApiLinks('/api/users');

        self::assertArrayHasKey('self', $links);
        self::assertStringContainsString('page[number]=2', $links['self']);
        self::assertStringContainsString('page[size]=10', $links['self']);
    }

    #[Test]
    public function json_api_links_prev_null_on_first(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 1, perPage: 10);
        $links = $p->toJsonApiLinks('/api/users');

        self::assertNull($links['prev']);
    }

    #[Test]
    public function json_api_links_next_null_on_last(): void
    {
        $p = new OffsetPaginator([], total: 50, page: 5, perPage: 10);
        $links = $p->toJsonApiLinks('/api/users');

        self::assertNull($links['next']);
    }

    // ── Iterable input ─────────────────────────────────────────

    #[Test]
    public function accepts_iterable_input(): void
    {
        $gen = (function () {
            yield 'a';
            yield 'b';
        })();

        $p = new OffsetPaginator($gen, total: 10, page: 1, perPage: 5);
        self::assertSame(['a', 'b'], $p->items());
    }
}
