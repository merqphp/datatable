<?php

namespace Merq\DataTable\Sources;

use Closure;
use Illuminate\Support\Collection;
use Merq\DataTable\Contracts\ChecksExistence;
use Merq\DataTable\Contracts\Filterable;
use Merq\DataTable\Contracts\Paginatable;
use Merq\DataTable\Contracts\Sortable;
use Merq\DataTable\Contracts\Summarizable;
use Merq\DataTable\Pagination;
use Merq\DataTable\SortDirection;
use Merq\DataTable\SourceResult;

class CollectionSource implements Filterable, Paginatable, Sortable, Summarizable, ChecksExistence
{
    /**
     * @var Collection<array-key, mixed>
     */
    protected Collection $items;

    /**
     * @param  array<array-key, mixed>|Collection<array-key, mixed>  $items
     */
    public function __construct(array|Collection $items)
    {
        $this->items = new Collection($items);
    }

    public function hasRows(): bool
    {
        return $this->items->isNotEmpty();
    }

    public function filtered(Closure $constraint): static
    {
        return new static($constraint(new Collection($this->items)));
    }

    public function sorted(string|Closure $using, SortDirection $direction): static
    {
        $items = new Collection($this->items);

        return new static($using instanceof Closure
            ? $using($items, $direction)
            : $items->sortBy($using, SORT_REGULAR, $direction === SortDirection::Descending));
    }

    public function summarize(Closure $summary): mixed
    {
        return $summary(new Collection($this->items));
    }

    public function get(): SourceResult
    {
        return new SourceResult(new Collection($this->items));
    }

    /**
     * Retrieve a page while preserving the original row keys.
     */
    public function paginate(int $perPage, int $page = 1): SourceResult
    {
        $pagination = new Pagination($page, $perPage, $this->items->count());

        return new SourceResult(
            $this->items->forPage($pagination->currentPage, $pagination->perPage),
            $pagination,
        );
    }
}
