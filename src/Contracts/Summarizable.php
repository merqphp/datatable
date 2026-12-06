<?php

namespace Merq\DataTable\Contracts;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface Summarizable extends Source
{
    /**
     * Evaluate the summary on an independent query or collection of all matching rows.
     *
     * @param  Closure(Builder|Collection): mixed  $summary
     */
    public function summarize(Closure $summary): mixed;
}
