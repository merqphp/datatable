<?php

namespace Merq\DataTable\Contracts;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder as ScoutBuilder;

interface Filterable extends Source
{
    /**
     * Return a constrained source, leaving the original available for another request.
     *
     * @param  Closure(Builder|ScoutBuilder|Collection): (Builder|ScoutBuilder|Collection) $constraint
     */
    public function filtered(Closure $constraint): static;
}
