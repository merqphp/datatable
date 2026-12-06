<?php

namespace Merq\DataTable\Sources;

use Closure;
use Illuminate\Support\Collection;
use Merq\DataTable\Contracts\Filterable;
use Merq\DataTable\Contracts\Paginatable;
use Merq\DataTable\Contracts\Sortable;
use Merq\DataTable\Pagination;
use Merq\DataTable\SourceResult;

class CollectionSource implements Filterable, Paginatable, Sortable
{
    /**
     * Items stored with their original source keys.
     *
     * @var Collection<array-key, mixed>
     */
    protected Collection $items;

    /**
     * Create a data source from an array or collection.
     *
     * @param  array<array-key, mixed>|Collection<array-key, mixed>  $items
     */
    public function __construct(array|Collection $items)
    {
        $this->items = new Collection($items);
    }

    /**
     * Apply the constraint to a copy of the collection.
     */
    public function filtered(Closure $constraint): static
    {
        return new static($constraint(new Collection($this->items)));
    }

    /**
     * Order a copy of the collection by attribute or callback.
     */
    public function sorted(string|Closure $using, string $direction): static
    {
        /**
         * Collection passed to the sort callback with its original keys.
         */
        $items = new Collection($this->items);

        return new static($using instanceof Closure
            ? $using($items, $direction)
            : $items->sortBy($using, SORT_REGULAR, $direction === 'desc'));
    }

    /**
     * Retrieve all items without modifying the source collection.
     */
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
