<?php

namespace Merq\DataTable\Sources;

use Closure;
use Laravel\Scout\Builder;
use Laravel\Scout\Engines\CollectionEngine;
use Laravel\Scout\Engines\DatabaseEngine;
use LogicException;
use Merq\DataTable\Contracts\ChecksExistence;
use Merq\DataTable\Contracts\Filterable;
use Merq\DataTable\Contracts\Paginatable;
use Merq\DataTable\Contracts\Sortable;
use Merq\DataTable\Contracts\Summarizable;
use Merq\DataTable\Pagination;
use Merq\DataTable\SourceResult;

class ScoutSource implements Filterable, Paginatable, Sortable, Summarizable, ChecksExistence
{
    public function __construct(
        /**
         * Base Scout search whose index, term and constraints are used for table queries.
         */
        protected Builder $builder,
    ) {}

    public function hasRows(): bool
    {
        return $this->paginate(1)->items->isNotEmpty();
    }

    public function filtered(Closure $constraint): static
    {
        $builder = clone $this->builder;

        return new static($constraint($builder) ?? $builder);
    }

    public function sorted(string|Closure $using, string $direction): static
    {
        $builder = clone $this->builder;
        $builder->orders = [];

        return new static($using instanceof Closure
            ? ($using($builder, $direction) ?? $builder)
            : $builder->orderBy($using, $direction));
    }

    public function summarize(Closure $summary): mixed
    {
        return $summary($this->get()->items);
    }

    /**
     * Read numbered batches because external engines can cap an unpaginated search at one result window.
     */
    public function get(): SourceResult
    {
        $builder = clone $this->builder;
        $engine = $builder->model->searchableUsing();
        if ($engine instanceof DatabaseEngine || $engine instanceof CollectionEngine) {
            return new SourceResult($builder->get());
        }

        $size = min(100, $builder->limit ?? 100);
        if ($size < 1) {
            return new SourceResult($builder->model->newCollection());
        }

        $first = $builder->paginate($size, page: 1);
        $total = min($first->total(), $builder->limit ?? PHP_INT_MAX);
        $items = $first->getCollection()->take($total);
        $pages = (int) ceil($total / $size);
        for ($page = 2; $page <= $pages; $page++) {
            $batch = (clone $this->builder)->paginate($size, page: $page);
            if ($batch->isEmpty()) {
                break;
            }
            foreach ($batch->getCollection()->take($total - $items->count()) as $item) {
                $items->push($item);
            }
        }

        if ($items->count() < $total) {
            throw new LogicException('Scout could not return every matching record. Check the index and its pagination limit before requesting all results.');
        }

        return new SourceResult($items);
    }

    public function paginate(int $perPage, int $page = 1): SourceResult
    {
        $page = max(1, $page);
        $results = (clone $this->builder)->paginate($perPage, page: $page);
        $total = min($results->total(), $this->builder->limit ?? PHP_INT_MAX);
        $pagination = new Pagination($page, $perPage, $total);
        if ($total > 0 && $page !== $pagination->currentPage) {
            $results = (clone $this->builder)->paginate($perPage, page: $pagination->currentPage);
        }

        $remaining = $total - ($pagination->currentPage - 1) * $perPage;

        return new SourceResult($results->getCollection()->take($remaining), $pagination);
    }
}
