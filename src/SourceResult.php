<?php

namespace Merq\DataTable;

use Closure;
use Illuminate\Support\Collection;
use LogicException;
use Merq\DataTable\Contracts\Source;
use Merq\DataTable\Contracts\Summarizable;

class SourceResult
{
    /**
     * Filtered source used to compute summaries across pages.
     */
    protected ?Source $source = null;

    /**
     * @param  Collection<array-key, mixed>  $items
     */
    public function __construct(
        /**
         * @var Collection<array-key, mixed> Rows returned for this page or unpaginated result.
         */
        public readonly Collection $items,
        /**
         * Navigation for the current result. Null when pagination is disabled.
         */
        public readonly Pagination|CursorPagination|null $pagination = null,
    ) {}

    /**
     * Keep the filtered source available for whole-result summaries without changing the source's own result.
     */
    public function withSource(Source $source): static
    {
        $result = clone $this;
        $result->source = $source;

        return $result;
    }

    /**
     * Evaluate the callback on the page or delegate it to the full matching source.
     */
    public function summarize(Closure $using, bool $all = false): mixed
    {
        if (! $all) {
            return $using(clone $this->items);
        }

        if (! $this->source instanceof Summarizable) {
            throw new LogicException('The table source must implement Summarizable to summarize all matching rows.');
        }

        return $this->source->summarize($using);
    }
}
