<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Str;

trait InteractsWithPagination
{
    /**
     * The Livewire call that takes $paginator to $page: the app's $action with :page replaced ("goToPage(:page)"),
     * else WithPagination's own. $page is a number, "previous", "next", or a JavaScript expression ("page") for a page
     * known only in the browser. A cursor paginator goes to its previous or next cursor.
     */
    public function paginationAction(object $paginator, int|string $page, ?string $action = null): string
    {
        if ($page === 'previous' || $page === 'next') {
            if (method_exists($paginator, 'getCursorName')) {
                $cursor = $page === 'next' ? $paginator->nextCursor() : $paginator->previousCursor();

                return "setPage('{$cursor?->encode()}','{$paginator->getCursorName()}')";
            }

            if (! $action) {
                return "{$page}Page('{$paginator->getPageName()}')";
            }

            $page = $paginator->currentPage() + ($page === 'next' ? 1 : -1);
        }

        return $action ? Str::replace(':page', (string) $page, $action) : "setPage({$page}, '{$paginator->getPageName()}')";
    }
}
