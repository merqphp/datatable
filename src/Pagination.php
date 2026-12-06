<?php

namespace Merq\DataTable;

use InvalidArgumentException;

class Pagination
{
    /**
     * Requested page clamped to the available one-based page range.
     */
    public readonly int $currentPage;

    /**
     * Final one-based page number. Empty results still have a first page.
     */
    public readonly int $lastPage;

    /**
     * Build pagination metadata from a requested page and item count.
     */
    public function __construct(
        int $currentPage,
        /**
         * @var positive-int Maximum number of rows on a page.
         */
        public readonly int $perPage,
        /**
         * @var non-negative-int Number of matching rows across all pages.
         */
        public readonly int $total,
    ) {
        if ($perPage < 1 || $total < 0) {
            throw new InvalidArgumentException('Pagination requires a positive page size and a non-negative total.');
        }

        $this->lastPage = max(1, (int) ceil($total / $perPage));
        $this->currentPage = min(max(1, $currentPage), $this->lastPage);
    }
}
