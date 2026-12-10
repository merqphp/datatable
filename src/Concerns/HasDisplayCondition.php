<?php

namespace Merq\DataTable\Concerns;

use Closure;
use Illuminate\Http\Request;
use Merq\DataTable\FilterState;

trait HasDisplayCondition
{
    /**
     * @var bool|(Closure(FilterState, Request): bool)
     */
    protected bool|Closure $displayCondition = true;

    /**
     * Replace the visibility condition. The callback receives the table's filter state and current request.
     * Pass null to restore unconditional visibility.
     *
     * @param  bool|(Closure(FilterState, Request): bool)|null  $condition
     */
    public function displayWhen(bool|Closure|null $condition): static
    {
        $this->displayCondition = $condition ?? true;

        return $this;
    }

    /**
     * @param  bool|(Closure(FilterState, Request): bool)|null  $condition
     */
    public function displayUnless(bool|Closure|null $condition): static
    {
        return $this->displayWhen($condition instanceof Closure
            ? fn (FilterState $filters, Request $request) => ! $condition($filters, $request)
            : ! $condition);
    }

    public function shouldDisplay(FilterState $filters): bool
    {
        return $this->displayCondition instanceof Closure
            ? ($this->displayCondition)($filters, $filters->request)
            : $this->displayCondition;
    }
}
