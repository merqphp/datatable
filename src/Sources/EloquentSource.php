<?php

namespace Merq\DataTable\Sources;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use LogicException;
use Merq\DataTable\Contracts\ChecksExistence;
use Merq\DataTable\Contracts\CursorPaginatable;
use Merq\DataTable\Contracts\Filterable;
use Merq\DataTable\Contracts\Paginatable;
use Merq\DataTable\Contracts\Sortable;
use Merq\DataTable\Contracts\Summarizable;
use Merq\DataTable\Contracts\StreamsRows;
use Merq\DataTable\CursorPagination;
use Merq\DataTable\Pagination;
use Merq\DataTable\SortDirection;
use Merq\DataTable\SourceResult;

class EloquentSource implements Filterable, Paginatable, CursorPaginatable, Sortable, Summarizable, ChecksExistence, StreamsRows
{
    public function __construct(
        /**
         * Base Eloquent query whose constraints are preserved across table requests.
         */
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
    public function sorted(string|Closure $using, SortDirection $direction): static
    {
        $builder = (clone $this->builder)->reorder();

        return new static($using instanceof Closure
            ? ($using($builder, $direction) ?? $builder)
            : $builder->orderBy($using, $direction->value));
    }

    public function getBuilder(): Builder
    {
        return $this->builder;
    }

    public function summarize(Closure $summary): mixed
    {
        return $summary(clone $this->builder);
    }

    public function rows(): iterable
    {
        return (clone $this->builder)->applyScopes()->withoutGlobalScopes()->lazy();
    }

    /**
     * Narrow a primary-key selection in SQL when the hydrated key maps directly to the source column.
     *
     * @param  list<int|string>  $keys
     */
    public function rowsForKeys(array $keys, string|Closure|null $rowKey): iterable
    {
        $builder = (clone $this->builder)->applyScopes()->withoutGlobalScopes();
        $model = $builder->getModel();
        $key = $model->getKeyName();
        $query = $builder->getQuery();

        // A projection, accessor or bounded query can change which row a displayed key identifies.
        if (($rowKey !== null && $rowKey !== $key) || $model->hasAnyGetMutator($key)
            || ($model->hasCast($key) && ! $model->hasCast($key, [$model->getKeyType()]))
            || $query->from !== $model->getTable() || $query->columns !== null || $query->joins
            || $query->groups || $query->unions || $query->groupLimit || $query->beforeQueryCallbacks
            || $query->limit !== null || $query->offset !== null
            || in_array('or', array_column($query->wheres, 'boolean'), true)) {
            return $builder->lazy();
        }

        if (in_array($model->getKeyType(), ['int', 'integer'], true)) {
            // whereKey() casts integers. A string key can exceed PHP's integer range.
            if (count(array_filter($keys, 'is_int')) !== count($keys)) {
                return $builder->lazy();
            }
        } else {
            // Reserve room for the original query's bindings on databases with a low parameter limit.
            if (count($keys) + count($query->getBindings()) > 900) {
                return $builder->lazy();
            }

            // Native UUID columns on these drivers reject malformed submitted IDs before hydration.
            if (in_array($query->getConnection()->getDriverName(), ['pgsql', 'sqlsrv'], true)
                && ! Arr::every($keys, fn ($id) => Str::isUuid($id))) {
                return $builder->lazy();
            }
        }

        return $builder->whereKey($keys)->lazy();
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

    public function cursorPaginate(int $perPage, ?string $cursor = null): SourceResult
    {
        $builder = (clone $this->builder)->applyScopes()->withoutGlobalScopes();
        $orders = $builder->getQuery()->orders ?? [];
        foreach ($orders as $order) {
            if (! is_string($order['column'] ?? null)) {
                throw new LogicException('Cursor pagination requires ordering by selected, non-null columns.');
            }
        }

        $columns = array_column($orders, 'column');
        $model = $builder->getModel();
        if (! in_array($model->getKeyName(), $columns, true) && ! in_array($model->getQualifiedKeyName(), $columns, true)) {
            $builder->orderBy($model->getQualifiedKeyName());
            $columns[] = $model->getQualifiedKeyName();
        }

        $position = $this->resolveCursor($cursor, $columns);
        $paginator = (clone $builder)->cursorPaginate($perPage, cursor: $position ?? '');
        if ($position !== null && $paginator->isEmpty()) {
            $paginator = $builder->cursorPaginate($perPage, cursor: '');
        }

        return new SourceResult($paginator->getCollection(), new CursorPagination(
            $perPage,
            $this->encodeCursor($paginator->previousCursor()),
            $this->encodeCursor($paginator->nextCursor()),
        ));
    }

    protected function encodeCursor(?Cursor $cursor): ?string
    {
        if ($cursor !== null && in_array(null, $cursor->toArray(), true)) {
            throw new LogicException('Select the primary key and all non-null sort columns when using cursor pagination.');
        }

        return $cursor?->encode();
    }

    protected function resolveCursor(?string $encoded, array $columns): ?Cursor
    {
        $cursor = Cursor::fromEncoded($encoded);
        if ($cursor === null || ! is_bool($cursor->pointsToNextItems())) {
            return null;
        }

        $parameters = $cursor->toArray();
        unset($parameters['_pointsToNextItems']);
        if (count($parameters) !== count($columns)) {
            return null;
        }

        foreach ($columns as $column) {
            if (! is_scalar($parameters[$column] ?? null)) {
                return null;
            }
        }

        return $cursor;
    }
}
