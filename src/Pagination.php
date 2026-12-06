<?php

namespace Merq\DataTable;

use InvalidArgumentException;

class Pagination
{
    public readonly int $currentPage;

    public readonly int $lastPage;

    /**
     * Build pagination metadata from a requested page and item count.
     */
    public function __construct(
        int $currentPage,
        public readonly int $perPage,
        public readonly int $total,
    ) {
        if ($perPage < 1 || $total < 0) {
            throw new InvalidArgumentException('Pagination requires a positive page size and a non-negative total.');
        }

        $this->lastPage = max(1, (int) ceil($total / $perPage));
        $this->currentPage = min(max(1, $currentPage), $this->lastPage);
    }
}
