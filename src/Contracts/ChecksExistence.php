<?php

namespace Merq\DataTable\Contracts;

interface ChecksExistence
{
    /**
     * Check for rows within the source's own scope before table search and filters are applied.
     */
    public function hasRows(): bool;
}
