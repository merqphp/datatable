<?php

namespace Merq\DataTable\Contracts;

use Closure;
use Merq\DataTable\SortDirection;

interface Sortable extends Source
{
    /**
     * Return an ordered source while keeping the original available for another request.
     */
    public function sorted(string|Closure $using, SortDirection $direction): static;
}
