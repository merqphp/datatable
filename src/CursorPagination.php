<?php

namespace Merq\DataTable;

class CursorPagination
{
    /**
     * A null cursor marks the end of navigation in that direction.
     */
    public function __construct(
        public readonly int $perPage,
        public readonly ?string $previousCursor,
        public readonly ?string $nextCursor,
    ) {}
}
