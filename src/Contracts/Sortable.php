<?php

namespace Merq\DataTable\Contracts;

use Closure;

interface Sortable extends Source
{
    /**
     * Return an ordered source while keeping the original available for another request.
     */
    public function sorted(string|Closure $using, string $direction): static;
}
