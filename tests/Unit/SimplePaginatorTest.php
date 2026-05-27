<?php
declare(strict_types=1);

namespace MonkeysLegion\Pagination\Tests\Unit;

use MonkeysLegion\Pagination\SimplePaginator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Tests for SimplePaginator.
 */
final class SimplePaginatorTest extends TestCase
{
    #[Test]
    public function auto_detects_more_when_extra_item(): void
    {
        // Pass 6 items with perPage=5 → strips last, hasMore=true
        $p = new SimplePaginator(['a', 'b', 'c', 'd', 'e', 'f'], page: 1, perPage: 5);

        self::assertTrue($p->hasMorePages);
        self::assertSame(5, $p->count());
        self::assertSame(['a', 'b', 'c', 'd', 'e'], $p->items());
    }

    #[Test]
    public function no_more_when_exact_items(): void
    {
        $p = new SimplePaginator(['a', 'b', 'c'], page: 1, perPage: 5);
        self::assertFalse($p->hasMorePages);
        self::assertSame(3, $p->count());
    }

    #[Test]
    public function no_more_when_fewer_items(): void
    {
        $p = new SimplePaginator(['a'], page: 1, perPage: 10);
        self::assertFalse($p->hasMorePages);
    }

    #[Test]
    public function has_previous_on_page_two(): void
    {
        $p = new SimplePaginator([], page: 2, perPage: 10);
        self::assertTrue($p->hasPreviousPage);
    }

    #[Test]
    public function no_previous_on_first_page(): void
    {
        $p = new SimplePaginator([], page: 1, perPage: 10);
        self::assertFalse($p->hasPreviousPage);
    }

    #[Test]
    public function current_page_hook(): void
    {
        $p = new SimplePaginator([], page: 4, perPage: 10);
        self::assertSame(4, $p->currentPage);
    }

    #[Test]
    public function total_is_null(): void
    {
        $p = new SimplePaginator([], page: 1, perPage: 10);
        self::assertNull($p->total());
    }

    // ── Metadata ───────────────────────────────────────────────

    #[Test]
    public function to_meta_keys(): void
    {
        $p = new SimplePaginator(['a', 'b'], page: 2, perPage: 10);
        $meta = $p->toMeta();

        self::assertSame(2, $meta['current_page']);
        self::assertSame(10, $meta['per_page']);
        self::assertFalse($meta['has_more']);
    }

    // ── RFC 8288 Links ─────────────────────────────────────────

    #[Test]
    public function to_links_has_first(): void
    {
        $p = new SimplePaginator([], page: 1, perPage: 10);
        $links = $p->toLinks('/api/users');

        self::assertArrayHasKey('first', $links);
    }

    #[Test]
    public function to_links_has_next_when_more(): void
    {
        // 11 items → strips to 10, hasMore=true
        $items = range(1, 11);
        $p = new SimplePaginator($items, page: 1, perPage: 10);
        $links = $p->toLinks('/api/users');

        self::assertArrayHasKey('next', $links);
        self::assertStringContainsString('page=2', $links['next']);
    }

    #[Test]
    public function to_links_no_next_when_not_more(): void
    {
        $p = new SimplePaginator(['a'], page: 1, perPage: 10);
        $links = $p->toLinks('/api/users');

        self::assertArrayNotHasKey('next', $links);
    }

    #[Test]
    public function to_links_no_last(): void
    {
        // Simple paginator doesn't know total → no 'last'
        $p = new SimplePaginator([], page: 1, perPage: 10);
        $links = $p->toLinks('/api/users');

        self::assertArrayNotHasKey('last', $links);
    }

    #[Test]
    public function to_link_header_format(): void
    {
        $items = range(1, 11);
        $p = new SimplePaginator($items, page: 2, perPage: 10);
        $header = $p->toLinkHeader('/api/users');

        self::assertStringContainsString('rel="first"', $header);
        self::assertStringContainsString('rel="prev"', $header);
        self::assertStringContainsString('rel="next"', $header);
    }

    #[Test]
    public function per_page_returns_configured(): void
    {
        $p = new SimplePaginator([], page: 1, perPage: 15);
        self::assertSame(15, $p->perPage());
    }

    #[Test]
    public function has_more_method(): void
    {
        $items = range(1, 6);
        $p = new SimplePaginator($items, page: 1, perPage: 5);
        self::assertTrue($p->hasMore());

        $p2 = new SimplePaginator(['a'], page: 1, perPage: 5);
        self::assertFalse($p2->hasMore());
    }

    #[Test]
    public function to_links_handles_existing_query_string(): void
    {
        $p = new SimplePaginator(range(1, 6), page: 1, perPage: 5);
        $links = $p->toLinks('/api/users?filter=active');

        self::assertStringContainsString('&page=1', $links['first']);
        self::assertStringContainsString('&page=2', $links['next']);
    }

    #[Test]
    public function to_links_prev_when_page_two(): void
    {
        $p = new SimplePaginator([], page: 2, perPage: 10);
        $links = $p->toLinks('/api/items');

        self::assertArrayHasKey('prev', $links);
        self::assertStringContainsString('page=1', $links['prev']);
    }
}
