<?php

namespace Merq\DataTable\Contracts;

use Merq\DataTable\SourceResult;

interface CursorPaginatable extends Source
{
    /**
     * Return a slice and its navigation cursors. A null cursor requests the first slice.
     */
    public function cursorPaginate(int $perPage, ?string $cursor = null): SourceResult;
}
