<?php

namespace Merq\DataTable\Sources;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Merq\DataTable\Contracts\ChecksExistence;
use Merq\DataTable\Contracts\Filterable;
use Merq\DataTable\Contracts\Paginatable;
use Merq\DataTable\Contracts\Sortable;
use Merq\DataTable\Pagination;
use Merq\DataTable\SourceResult;

class EloquentSource implements Filterable, Paginatable, Sortable, ChecksExistence
{
    public function __construct(
        protected Builder $builder,
    ) {}

    public function hasRows(): bool
    {
        return (clone $this->builder)->exists();
    }

    public function filtered(Closure $constraint): static
    {
        return new static($constraint(clone $this->builder));
    }

    /**
     * Replace the ordering on a clone of the query.
     */
    public function sorted(string|Closure $using, string $direction): static
    {
        $builder = (clone $this->builder)->reorder();

        return new static($using instanceof Closure
            ? ($using($builder, $direction) ?? $builder)
            : $builder->orderBy($using, $direction));
    }

    public function getBuilder(): Builder
    {
        return $this->builder;
    }

    public function get(): SourceResult
    {
        return new SourceResult((clone $this->builder)->get());
    }

    public function paginate(int $perPage, int $page = 1): SourceResult
    {
        $builder = clone $this->builder;
        $pagination = new Pagination($page, $perPage, $builder->toBase()->getCountForPagination());

        $paginator = $builder->paginate(
            perPage: $pagination->perPage,
            page: $pagination->currentPage,
            total: $pagination->total,
        );

        return new SourceResult($paginator->getCollection(), $pagination);
    }
}
