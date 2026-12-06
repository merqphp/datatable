<?php

namespace Merq\DataTable\Contracts;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface Filterable extends Source
{
    /**
     * Return a constrained source, leaving the original available for another request.
     *
     * @param  Closure(Builder|Collection): (Builder|Collection) $constraint
     */
    public function filtered(Closure $constraint): static;
}
