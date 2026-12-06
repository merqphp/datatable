<?php

namespace Merq\DataTable;

use Illuminate\Support\Collection;

class SourceResult
{
    /**
     * @param  Collection<array-key, mixed>  $items
     */
    public function __construct(
        public readonly Collection $items,
        public readonly Pagination|CursorPagination|null $pagination = null,
    ) {}
}
