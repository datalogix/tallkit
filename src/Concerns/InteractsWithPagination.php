<?php

namespace TALLKit\Concerns;

use Illuminate\Support\Str;

trait InteractsWithPagination
{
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
