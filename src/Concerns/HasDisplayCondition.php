<?php

namespace Merq\DataTable\Concerns;

use Closure;
use Merq\DataTable\FilterState;

trait HasDisplayCondition
{
    /**
     * @var bool|(Closure(FilterState): bool)
     */
    protected bool|Closure $displayCondition = true;

    /**
     * Replace the visibility condition. The callback receives the current table's filter state.
     * Pass null to restore unconditional visibility.
     *
     * @param  bool|(Closure(FilterState): bool)|null  $condition
     */
    public function displayWhen(bool|Closure|null $condition): static
    {
        $this->displayCondition = $condition ?? true;

        return $this;
    }

    public function displayUnless(bool|Closure|null $condition): static
    {
        return $this->displayWhen($condition instanceof Closure
            ? fn (FilterState $filters) => ! $condition($filters)
            : ! $condition);
    }

    public function shouldDisplay(FilterState $filters): bool
    {
        return $this->displayCondition instanceof Closure
            ? ($this->displayCondition)($filters)
            : $this->displayCondition;
    }
}
