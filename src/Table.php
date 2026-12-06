<?php

namespace Merq\DataTable;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Traits\Conditionable;
use Inertia\PropertyContext;
use Inertia\ProvidesInertiaProperty;
use InvalidArgumentException;
use Laravel\Scout\Builder as ScoutBuilder;
use LogicException;
use Merq\DataTable\Contracts\ChecksExistence;
use Merq\DataTable\Contracts\CursorPaginatable;
use Merq\DataTable\Contracts\Filterable;
use Merq\DataTable\Contracts\Paginatable;
use Merq\DataTable\Contracts\Source;
use Merq\DataTable\Contracts\Sortable;
use Merq\DataTable\Filters\Search;
use Merq\DataTable\Filters\Filter;
use Merq\DataTable\Sources\CollectionSource;
use Merq\DataTable\Sources\EloquentSource;
use Merq\DataTable\Sources\ScoutSource;

class Table implements ProvidesInertiaProperty
{
    use Conditionable;

    protected ?Source $source = null;

    protected ?ColumnCollection $columns = null;

    protected ?bool $paginate = null;

    protected bool $cursorPagination = false;

    /**
     * @var list<int>
     */
    protected array $perPageOptions = [25, 50, 100];

    protected ?int $defaultPerPage = null;

    protected ?string $queryPrefix = null;

    protected ?Search $search = null;

    /**
     * @var array<string, Filter>|null
     */
    protected ?array $filterDefinitions = null;

    /**
     * @var list<Filter>
     */
    protected array $additionalFilters = [];

    protected ?string $defaultSortColumn = null;

    protected string $defaultSortDirection = 'asc';

    /**
     * Set the column order used on initial load and when the user clears sorting.
     */
    public function defaultSort(string $column, string $direction = 'asc'): static
    {
        if (! in_array($direction, ['asc', 'desc'], true)) {
            throw new InvalidArgumentException('The default sort direction must be asc or desc.');
        }

        $this->defaultSortColumn = $column;
        $this->defaultSortDirection = $direction;

        return $this;
    }

    /**
     * Resolve the requested sort column and direction, falling back to the table default.
     *
     * @return array{?string, string}
     */
    protected function resolveSort(Request $request): array
    {
        $columns = $this->getColumns()->all();
        if ($this->defaultSortColumn !== null && $columns->get($this->defaultSortColumn)?->getSortUsing() === null) {
            throw new LogicException('The default sort column must exist and be sortable.');
        }

        $query = $request->query();

        $id = $query[$this->qualifyQueryField('sort_by')] ?? null;

        $direction = $query[$this->qualifyQueryField('sort_direction')] ?? null;
        if (is_string($id) && $columns->get($id)?->getSortUsing() !== null && in_array($direction, ['asc', 'desc'], true)) {
            return [$id, $direction];
        }

        return [$this->defaultSortColumn, $this->defaultSortDirection];
    }

    /**
     * Search the given attributes or use a custom callback. Omit the attributes to search the Scout index.
     *
     * @param  list<string>|Closure|null  $attributes
     */
    public function searchable(array|Closure|null $attributes = null): static
    {
        $this->search = $attributes === [] ? null : new Search($attributes);

        return $this;
    }

    /**
     * @return array<array-key, Filter|null>
     */
    public function filters(): array
    {
        return [];
    }

    public function filter(Filter $filter): static
    {
        $this->additionalFilters[] = $filter;
        $this->filterDefinitions = null;

        return $this;
    }

    public function withFilters(iterable $filters): static
    {
        foreach ($filters as $filter) {
            if ($filter !== null) {
                $this->filter($filter);
            }
        }

        return $this;
    }

    /**
     * @return array<string, Filter>
     */
    protected function getFilters(): array
    {
        if ($this->filterDefinitions === null) {
            $this->filterDefinitions = [];
            foreach ([...$this->filters(), ...$this->additionalFilters] as $filter) {
                if ($filter !== null) {
                    $this->filterDefinitions[$filter->getName()] = $filter;
                }
            }
        }

        return $this->filterDefinitions;
    }

    protected function filterValues(Request $request): iterable
    {
        $query = $request->query();

        if ($this->search !== null) {
            $field = $this->qualifyQueryField('search');
            $term = is_string($query[$field] ?? null) ? trim($query[$field]) : '';
            yield [$this->search, $field, $term];
        }

        foreach ($this->getFilters() as $filter) {
            $name = $filter->getName();
            if (! preg_match('/^[a-zA-Z0-9_-]+$/D', $name) || in_array($name, ['page', 'cursor', 'limit', 'search', 'sort_by', 'sort_direction'], true)) {
                throw new InvalidArgumentException("Invalid filter name [{$name}].");
            }

            $field = $this->qualifyQueryField($name);
            yield [$filter, $field, $filter->resolve($query[$field] ?? null)];
        }
    }

    protected function filterIsApplied(string|array|null $value): bool
    {
        return $value !== null && $value !== [] && $value !== '';
    }

    public static function make(Source|Builder|ScoutBuilder|Collection|array|null $source = null): static
    {
        $table = app(static::class);

        if ($source !== null) {
            $table->setSource($source);
        }

        return $table;
    }

    /**
     * Define the default data source for the table.
     */
    public function source(): Source|Builder|ScoutBuilder|Collection|array|null
    {
        return null;
    }

    /**
     * Set the data source, adapting builders, collections and arrays.
     */
    public function setSource(Source|Builder|ScoutBuilder|Collection|array $source): static
    {
        $this->source = match (true) {
            $source instanceof Source => $source,
            $source instanceof Builder => new EloquentSource($source),
            $source instanceof ScoutBuilder => new ScoutSource($source),
            default => new CollectionSource($source),
        };

        return $this;
    }

    public function getSource(): Source
    {
        if ($this->source === null) {
            $source = $this->source();

            if ($source === null) {
                throw new LogicException('A table source must be provided through make(), setSource(), or source().');
            }

            $this->setSource($source);
        }

        return $this->source;
    }

    public function getResult(?Request $request = null): SourceResult
    {
        $request ??= request();
        $source = $this->getSource();

        foreach ($this->filterValues($request) as [$filter, , $value]) {
            if (! $this->filterIsApplied($value)) {
                continue;
            }

            if (! $source instanceof Filterable) {
                throw new LogicException('The table source must implement Filterable to apply search or filters.');
            }
            $source = $source->filtered(fn ($items) => $filter->apply($items, $value));
        }

        [$id, $direction] = $this->resolveSort($request);
        if ($id !== null) {
            if (! $source instanceof Sortable) {
                throw new LogicException('The table source must implement Sortable to apply sorting.');
            }
            $source = $source->sorted($this->getColumns()->all()->get($id)->getSortUsing(), $direction);
        }

        return $this->readPage($source, $request)->withSource($source);
    }

    protected function readPage(Source $source, Request $request): SourceResult
    {
        if (! $this->cursorPagination && ! ($this->paginate ?? $source instanceof Paginatable)) {
            return $source->get();
        }

        $perPage = $this->resolvePositiveInteger($request->query($this->qualifyQueryField('limit')));
        if (! in_array($perPage, $this->getPerPageOptions(), true)) {
            $perPage = $this->getDefaultPerPage();
        }

        if ($this->cursorPagination) {
            if (! $source instanceof CursorPaginatable) {
                throw new LogicException('The table source must implement CursorPaginatable to enable cursor pagination.');
            }

            $cursor = $request->query($this->qualifyQueryField('cursor'));

            return $source->cursorPaginate($perPage, is_string($cursor) ? $cursor : null);
        }

        if (! $source instanceof Paginatable) {
            throw new LogicException('The table source must implement Paginatable to enable pagination.');
        }

        $page = $this->resolvePositiveInteger($request->query($this->qualifyQueryField('page'))) ?? 1;

        return $source->paginate($perPage, $page);
    }

    /**
     * Retrieve the current page or all items when pagination is disabled.
     *
     * @return Collection<array-key, mixed>
     */
    public function getItems(): Collection
    {
        return $this->getResult()->items;
    }

    /**
     * Pass null to paginate only when the source implements Paginatable.
     */
    public function paginate(?bool $paginate = true): static
    {
        $this->paginate = $paginate;
        $this->cursorPagination = false;

        return $this;
    }

    /**
     * Navigate by cursor without counting rows. Pass false to return to automatic pagination.
     */
    public function cursorPaginate(bool $enabled = true): static
    {
        $this->paginate(null);
        $this->cursorPagination = $enabled;

        return $this;
    }

    public function defaultPerPage(?int $perPage = null): static
    {
        if ($perPage !== null && $perPage < 1) {
            throw new InvalidArgumentException('The default page size must be positive.');
        }

        $this->defaultPerPage = $perPage;

        return $this;
    }

    /**
     * An empty list fixes the page size and hides the page-size selector.
     *
     * @param  list<int>  $options
     */
    public function perPageOptions(array $options): static
    {
        foreach ($options as $option) {
            if (! is_int($option) || $option < 1) {
                throw new InvalidArgumentException('Page size options must be positive integers.');
            }
        }

        $this->perPageOptions = array_values(array_unique($options));

        return $this;
    }

    public function getDefaultPerPage(): int
    {
        $perPage = $this->defaultPerPage ?? ($this->perPageOptions[0] ?? 25);

        if ($perPage < 1) {
            throw new InvalidArgumentException('The default page size must be positive.');
        }

        return $perPage;
    }

    /**
     * @return list<int>
     */
    public function getPerPageOptions(): array
    {
        if ($this->perPageOptions === []) {
            return [];
        }

        $default = $this->getDefaultPerPage();

        return in_array($default, $this->perPageOptions, true)
            ? $this->perPageOptions
            : [$default, ...$this->perPageOptions];
    }

    /**
     * Set a prefix for query parameters used by the table.
     */
    public function withQueryPrefix(?string $prefix): static
    {
        $this->queryPrefix = $prefix;

        return $this;
    }

    protected function qualifyQueryField(string $field): string
    {
        return ($this->queryPrefix ?? '').$field;
    }

    protected function resolvePositiveInteger(mixed $value): ?int
    {
        if (! is_int($value) && ! is_string($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $integer === false ? null : $integer;
    }

    /**
     * @return array<array-key, Column|null>|Collection<array-key, Column|null>|ColumnCollection
     */
    public function columns(): array|Collection|ColumnCollection
    {
        return [];
    }

    public function getColumns(): ColumnCollection
    {
        if ($this->columns === null) {
            $columns = $this->columns();

            $this->columns = $columns instanceof ColumnCollection ? $columns : ColumnCollection::of($columns);
        }

        return $this->columns;
    }

    public function column(Column $column): static
    {
        $this->getColumns()->add($column);

        return $this;
    }

    /**
     * Append columns or modify the current collection using a callback.
     *
     * @param  array<array-key, Column|null>|Collection<array-key, Column|null>|ColumnCollection|Closure(ColumnCollection): (ColumnCollection|Collection|array|null)  $columns
     */
    public function withColumns(array|Collection|ColumnCollection|Closure $columns): static
    {
        if ($columns instanceof Closure) {
            $current = $this->getColumns();
            $result = $columns($current);

            if ($result !== null) {
                $this->columns = $result instanceof ColumnCollection ? $result : ColumnCollection::of($result);
            }

            return $this;
        }

        foreach ($columns instanceof ColumnCollection ? $columns->all() : $columns as $column) {
            if ($column !== null) {
                $this->column($column);
            }
        }

        return $this;
    }

    protected function renderRow(mixed $resource, int|string $key): array
    {
        return [
            'key' => $resource instanceof Model ? ($resource->getKey() ?? $key) : $key,
            'cells' => $this->getColumns()->all()
                ->map(fn (Column $column, int|string $id): array => $column->renderCell((string) $id, $resource))
                ->values()
                ->all(),
        ];
    }

    protected function renderPagination(Pagination|CursorPagination|null $pagination, Request $request): ?array
    {
        if ($pagination === null) {
            return null;
        }

        $byCursor = $pagination instanceof CursorPagination;
        $pageName = $this->qualifyQueryField($byCursor ? 'cursor' : 'page');
        $perPageName = $this->qualifyQueryField('limit');
        $url = fn (int|string $position): string => $request->fullUrlWithQuery([
            $pageName => $position,
            $perPageName => $pagination->perPage,
        ]);
        $shared = [
            'mode' => $byCursor ? 'cursor' : 'page',
            'pageName' => $pageName,
            'perPageName' => $perPageName,
            'perPage' => $pagination->perPage,
            'perPageOptions' => $this->getPerPageOptions(),
        ];

        if ($byCursor) {
            return [
                ...$shared,
                'prevPageUrl' => $pagination->previousCursor === null ? null : $url($pagination->previousCursor),
                'nextPageUrl' => $pagination->nextCursor === null ? null : $url($pagination->nextCursor),
            ];
        }

        return [
            ...$shared,
            'currentPage' => $pagination->currentPage,
            'lastPage' => $pagination->lastPage,
            'total' => $pagination->total,
            'from' => $pagination->total === 0 ? null : ($pagination->currentPage - 1) * $pagination->perPage + 1,
            'to' => $pagination->total === 0 ? null : min($pagination->currentPage * $pagination->perPage, $pagination->total),
            'firstPageUrl' => $pagination->currentPage > 1 ? $url(1) : null,
            'prevPageUrl' => $pagination->currentPage > 1 ? $url($pagination->currentPage - 1) : null,
            'nextPageUrl' => $pagination->currentPage < $pagination->lastPage ? $url($pagination->currentPage + 1) : null,
            'lastPageUrl' => $pagination->currentPage < $pagination->lastPage ? $url($pagination->lastPage) : null,
        ];
    }

    protected function sourceHasRows(): bool
    {
        $source = $this->getSource();

        if ($source instanceof ChecksExistence) {
            return $source->hasRows();
        }

        return ($source instanceof Paginatable ? $source->paginate(1) : $source->get())->items->isNotEmpty();
    }

    /**
     * Build the table when Inertia resolves the property.
     */
    public function toInertiaProperty(PropertyContext $context): array
    {
        $result = $this->getResult($context->request);
        [$sortColumn, $direction] = $this->resolveSort($context->request);
        $controls = [];
        $hasConstraints = false;
        foreach ($this->filterValues($context->request) as [$filter, $field, $value]) {
            $hasConstraints = $hasConstraints || $this->filterIsApplied($value);
            if ($filter instanceof Search) {
                $controls['search'] = ['field' => $field, 'value' => $value];
            } else {
                $controls['filters'][] = $filter->toView($field, $value);
            }
        }

        if ($result->items->isEmpty()) {
            $controls['emptyState'] = $hasConstraints && $this->sourceHasRows() ? 'results' : 'table';
        }

        return [
            'columns' => $this->getColumns()->all()
                ->map(function (Column $column, int|string $id) use ($sortColumn, $direction, $result): array {
                    $header = $column->renderHeader((string) $id);
                    if ($column->getSortUsing() !== null) {
                        $header['sorting'] = [
                            'columnField' => $this->qualifyQueryField('sort_by'),
                            'directionField' => $this->qualifyQueryField('sort_direction'),
                            'direction' => $sortColumn === (string) $id ? $direction : null,
                            'defaultDirection' => $this->defaultSortColumn === (string) $id ? $this->defaultSortDirection : null,
                        ];
                    }

                    $summary = $column->renderSummary((string) $id, $result);
                    if ($summary !== null) {
                        $header['summary'] = $summary;
                    }

                    return $header;
                })
                ->values()
                ->all(),
            'rows' => $result->items
                ->map(fn (mixed $resource, int|string $key): array => $this->renderRow($resource, $key))
                ->values()
                ->all(),
            'pagination' => $this->renderPagination($result->pagination, $context->request),
            ...$controls,
        ];
    }
}
