<?php

namespace Merq\DataTable;

class CursorPagination
{
    /**
     * A null cursor marks the end of navigation in that direction.
     */
    public function __construct(
        /**
         * Maximum number of rows requested per page.
         */
        public readonly int $perPage,
        /**
         * Encoded cursor for the previous page, or null at the first page.
         */
        public readonly ?string $previousCursor,
        /**
         * Encoded cursor for the next page, or null at the last page.
         */
        public readonly ?string $nextCursor,
    ) {}
}
