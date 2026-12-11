<?php

namespace TALLKit\Tests\Unit\Concerns;

use Illuminate\Pagination\Cursor;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use TALLKit\Facades\TALLKit;

test('pagination action without an action of the app is WithPagination own', function () {
    $paginator = new LengthAwarePaginator([1], 97, 10, 3);

    $this->assertSame("setPage(5, 'page')", TALLKit::paginationAction($paginator, 5));
    $this->assertSame("previousPage('page')", TALLKit::paginationAction($paginator, 'previous'));
    $this->assertSame("nextPage('page')", TALLKit::paginationAction($paginator, 'next'));
    $this->assertSame("setPage(page, 'page')", TALLKit::paginationAction($paginator, 'page'));
});

test('pagination action fills the page in the action of the app', function () {
    $paginator = new LengthAwarePaginator([1], 97, 10, 3);

    $this->assertSame('go(5)', TALLKit::paginationAction($paginator, 5, 'go(:page)'));
    $this->assertSame('go(2)', TALLKit::paginationAction($paginator, 'previous', 'go(:page)'));
    $this->assertSame('go(4)', TALLKit::paginationAction($paginator, 'next', 'go(:page)'));
});

test('pagination action of a cursor paginator goes to its cursors', function () {
    $paginator = new CursorPaginator([['id' => 1], ['id' => 2]], 1, new Cursor(['id' => 5]), ['parameters' => ['id']]);

    $this->assertStringStartsWith("setPage('", TALLKit::paginationAction($paginator, 'next', 'go(:page)'));
    $this->assertStringEndsWith("','cursor')", TALLKit::paginationAction($paginator, 'previous'));
});
