<?php

namespace Merq\DataTable;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Traits\Conditionable;
use Inertia\PropertyContext;
use Inertia\ProvidesInertiaProperty;
use InvalidArgumentException;
use Laravel\Scout\Builder as ScoutBuilder;
use LogicException;
use Merq\DataTable\Concerns\HasActions;
use Merq\DataTable\Concerns\HasUserLayout;
use Merq\DataTable\Contracts\ChecksExistence;
use Merq\DataTable\Contracts\CursorPaginatable;
use Merq\DataTable\Contracts\Filterable;
use Merq\DataTable\Contracts\Paginatable;
use Merq\DataTable\Contracts\Source;
use Merq\DataTable\Contracts\Sortable;
use Merq\DataTable\Contracts\StreamsRows;
use Merq\DataTable\Filters\Search;
use Merq\DataTable\Filters\Filter;
use Merq\DataTable\Sources\CollectionSource;
use Merq\DataTable\Sources\EloquentSource;
use Merq\DataTable\Sources\ScoutSource;

class Table implements ProvidesInertiaProperty
{
    use Conditionable, HasActions, HasUserLayout;

    /**
     * @var (Closure(mixed): mixed)|null Projection exposed to the frontend for each returned row.
     */
    protected ?Closure $resourceMapper = null;

    /**
     * @var (Closure(Collection): void)|null Enrich the retrieved page before presentation.
     */
    protected ?Closure $afterRetrieved = null;

    /**
     * @var (Closure(mixed): ?string)|null Semantic highlight for each row.
     */
    protected ?Closure $highlight = null;

    /**
     * Attribute or callback supplying a stable row identity in place of the model or collection key.
     */
    protected string|Closure|null $rowKey = null;

    /**
     * @var bool|(Closure(mixed): bool) Selection policy evaluated against the original row.
     */
    protected bool|Closure $selectable = false;

    /**
     * Application-defined identity for selection when one table serves different datasets.
     */
    protected ?string $selectionScope = null;

    /**
     * Adapter supplied by the caller or resolved from source() on first access.
     */
    protected ?Source $source = null;

    /**
     * Registered column definitions, initialized on first access.
     */
    protected ?ColumnCollection $columns = null;

    /**
     * Null uses the pagination capabilities of the source.
     */
    protected ?bool $paginate = null;

    /**
     * Read pages using cursors when enabled.
     */
    protected bool $cursorPagination = false;

    /**
     * @var list<int>
     */
    protected array $perPageOptions = [25, 50, 100];

    /**
     * Page size used when the request omits a valid size.
     */
    protected ?int $defaultPerPage = null;

    /**
     * Prefix shared by this table's search, filter, sort and pagination parameters.
     */
    protected ?string $queryPrefix = null;

    /**
     * Null disables the search control and its query constraint.
     */
    protected ?Search $search = null;

    /**
     * @var array<string, Filter>|null
     */
    protected ?array $filterDefinitions = null;

    /**
     * @var list<Filter>
     */
    protected array $additionalFilters = [];

    /**
     * Filter names allowed before visibility conditions are evaluated. Null allows all names.
     *
     * @var list<string>|null
     */
    protected ?array $onlyFilters = null;

    /**
     * @var list<string> Filter names excluded even when explicitly allowed.
     */
    protected array $exceptFilters = [];

    /**
     * Disable filter widgets and their constraints independently of text search.
     */
    protected bool $withoutFilter = false;

    /**
     * Column IDs allowed before visibility conditions are evaluated. Null allows all IDs.
     *
     * @var list<string>|null
     */
    protected ?array $onlyColumns = null;

    /**
     * @var list<string> Column IDs excluded even when explicitly allowed.
     */
    protected array $exceptColumns = [];

    /**
     * Temporarily suppress all columns while retaining their definitions.
     */
    protected bool $withoutColumns = false;

    /**
     * Sortable column ID or source ordering callback used when no column sort is active.
     */
    protected string|Closure|null $defaultSort = null;

    /**
     * Suppress both interactive and default ordering on this table instance.
     */
    protected bool $sortingDisabled = false;

    /**
     * Direction used when the request has no active column sort.
     */
    protected SortDirection $defaultSortDirection = SortDirection::Ascending;

    /**
     * Order by a visible column or provide a source callback independent of any column.
     * Return the sorted collection or modify the builder. Pass null to restore the source order.
     */
    public function defaultSort(string|Closure|null $column, SortDirection $direction = SortDirection::Ascending): static
    {
        $this->defaultSort = $column;
        $this->defaultSortDirection = $direction;

        return $this;
    }

    /**
     * Ignore sorting query parameters and keep the original source order while disabled.
     */
    public function withoutSorting(bool $without = true): static
    {
        $this->sortingDisabled = $without;

        return $this;
    }

    /**
     * Resolve the requested sort column and direction, falling back to the table default.
     *
     * @return array{?string, SortDirection}
     */
    protected function resolveSort(Request $request, Collection $columns): array
    {
        if ($this->sortingDisabled) {
            return [null, $this->defaultSortDirection];
        }

        $defaultId = is_string($this->defaultSort) ? $this->defaultSort : null;
        if ($defaultId !== null) {
            $column = $this->column($defaultId);
            if ($column === null || (! $column->isSortingDisabled() && $column->getSortUsing() === null)) {
                throw new LogicException('The default sort column must exist and be sortable.');
            }
        }

        $query = $request->query();

        $id = $query[$this->qualifyQueryField('sort_by')] ?? null;

        $input = $query[$this->qualifyQueryField('sort_direction')] ?? null;
        $direction = is_string($input) ? SortDirection::tryFrom($input) : null;
        if ($direction !== null && is_string($id) && $columns->get($id)?->getSortUsing() !== null) {
            return [$id, $direction];
        }

        return [$columns->get($defaultId)?->getSortUsing() !== null ? $defaultId : null, $this->defaultSortDirection];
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
     * Remove the search control and ignore the search parameter on this table instance.
     */
    public function withoutSearch(): static
    {
        $this->search = null;

        return $this;
    }

    /**
     * @return array<array-key, Filter|null>
     */
    public function filters(): array
    {
        return [];
    }

    public function addFilter(Filter $filter): static
    {
        if ($this->filterDefinitions === null) {
            $this->additionalFilters[] = $filter;
        } else {
            $this->filterDefinitions[$filter->getName()] = $filter;
        }

        return $this;
    }

    public function withFilters(iterable $filters): static
    {
        foreach ($filters as $filter) {
            if ($filter !== null) {
                $this->addFilter($filter);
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

    /**
     * Access a registered definition to customize this table instance.
     */
    public function filter(string $name): ?Filter
    {
        return $this->getFilters()[$name] ?? null;
    }

    /**
     * Add names to the filter allowlist. An empty initial list selects none.
     */
    public function onlyFilters(string|array $names): static
    {
        $this->onlyFilters = array_merge($this->onlyFilters ?? [], (array) $names);

        return $this;
    }

    /**
     * Exclusions take precedence over onlyFilters().
     */
    public function exceptFilters(string|array $names): static
    {
        $this->exceptFilters = array_merge($this->exceptFilters, (array) $names);

        return $this;
    }

    /**
     * Disable all filter widgets and their constraints. Search is configured separately.
     */
    public function withoutFilter(bool $without = true): static
    {
        $this->withoutFilter = $without;

        return $this;
    }

    protected function filterState(Request $request): FilterState
    {
        $filters = $this->withoutFilter ? [] : collect($this->getFilters())
            ->only($this->onlyFilters)->except($this->exceptFilters)->all();

        foreach (array_keys($filters) as $name) {
            if (! preg_match('/^[a-zA-Z0-9_-]+$/D', $name) || in_array($name, ['page', 'cursor', 'limit', 'search', 'sort_by', 'sort_direction'], true)) {
                throw new InvalidArgumentException("Invalid filter name [{$name}].");
            }
        }

        if ($this->search !== null) {
            $filters = ['search' => $this->search] + $filters;
        }

        return new FilterState($filters, $request->query(), $this->queryPrefix ?? '', $request);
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

    /**
     * Enrich the current page in place, before rendering cells, resources and page summaries.
     * Keep row identities and membership intact. The callback also runs for unpaginated results.
     *
     * @param  (Closure(Collection): void)|null  $using
     */
    public function afterRetrieved(?Closure $using): static
    {
        $this->afterRetrieved = $using;

        return $this;
    }

    /**
     * Supply a semantic highlight name, or null for a row with no highlight.
     *
     * @param  (Closure(mixed): ?string)|null  $using
     */
    public function highlight(?Closure $using): static
    {
        $this->highlight = $using;

        return $this;
    }

    public function getResult(?Request $request = null): SourceResult
    {
        return $this->resolveTable($request ?? request())[0];
    }

    /**
     * Resolve visibility once for querying, sorting, and rendering this request.
     *
     * @return array{SourceResult, FilterState, Collection, ?string, SortDirection}
     */
    protected function resolveTable(Request $request): array
    {
        $filters = $this->filterState($request);
        [$source, $columns, $id, $direction] = $this->resolveSource($request, $filters);

        $result = $this->readPage($source, $request)->withSource($source);

        if ($this->afterRetrieved !== null) {
            ($this->afterRetrieved)($result->items);
        }

        return [$result, $filters, $columns, $id, $direction];
    }

    protected function visibleColumns(FilterState $filters): Collection
    {
        return $this->getColumns()->all()
            ->only($this->withoutColumns ? [] : $this->onlyColumns)
            ->except($this->exceptColumns)
            ->filter(fn (Column $column) => $column->shouldDisplay($filters));
    }

    /**
     * @return array{Source, Collection, ?string, SortDirection}
     */
    protected function resolveSource(Request $request, FilterState $filters): array
    {
        $columns = $this->visibleColumns($filters);

        $source = $this->filteredSource($filters);

        [$id, $direction] = $this->resolveSort($request, $columns);
        $order = $id !== null ? $columns->get($id)->getSortUsing() : null;
        if ($order === null && ! $this->sortingDisabled && $this->defaultSort instanceof Closure) {
            $order = $this->defaultSort;
        }
        if ($order !== null) {
            if (! $source instanceof Sortable) {
                throw new LogicException('The table source must implement Sortable to apply sorting.');
            }
            $source = $source->sorted($order, $direction);
        }

        return [$source, $columns, $id, $direction];
    }

    protected function filteredSource(FilterState $filters): Source
    {
        $source = $this->getSource();
        foreach ($filters->visible() as $name => $filter) {
            $constraint = $filters->isApplied($name)
                ? fn ($items) => $filter->apply($items, $filters->value($name))
                : ($filter instanceof Filter ? $filter->getFallback() : null);
            if ($constraint === null) {
                continue;
            }

            if (! $source instanceof Filterable) {
                throw new LogicException('The table source must implement Filterable to apply search or filters.');
            }
            $source = $source->filtered(fn ($items) => $constraint($items) ?? $items);
        }

        return $source;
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

    public function addColumn(?Column $column): static
    {
        if ($column !== null) {
            $this->getColumns()->add($column);
        }

        return $this;
    }

    /**
     * Append columns or modify the current collection using a callback.
     *
     * @param  array<array-key, Column|null>|Collection<array-key, Column|null>|ColumnCollection|(Closure(ColumnCollection): (ColumnCollection|Collection|array|null))|null  $columns
     */
    public function withColumns(array|Collection|ColumnCollection|Closure|null $columns): static
    {
        if ($columns === null) {
            return $this;
        }

        if ($columns instanceof Closure) {
            $current = $this->getColumns();
            $result = $columns($current);

            if ($result !== null) {
                $this->columns = $result instanceof ColumnCollection ? $result : ColumnCollection::of($result);
            }

            return $this;
        }

        foreach ($columns instanceof ColumnCollection ? $columns->all() : $columns as $column) {
            $this->addColumn($column);
        }

        return $this;
    }

    /**
     * Access a registered column by its ID, including one defined in columns().
     */
    public function column(string $name): ?Column
    {
        return $this->getColumns()->all()->get($name);
    }

    /**
     * Add IDs to the column allowlist while preserving the table's column order.
     */
    public function onlyColumns(string|array $names): static
    {
        $this->onlyColumns = array_merge($this->onlyColumns ?? [], (array) $names);

        return $this;
    }

    /**
     * Exclusions take precedence over onlyColumns().
     */
    public function exceptColumns(string|array $names): static
    {
        $this->exceptColumns = array_merge($this->exceptColumns, (array) $names);

        return $this;
    }

    public function withoutColumns(bool $without = true): static
    {
        $this->withoutColumns = $without;

        return $this;
    }

    /**
     * Expose the callback result as row.resource. Pass null to omit resources.
     */
    public function mapResource(?Closure $using): static
    {
        $this->resourceMapper = $using;

        return $this;
    }

    /**
     * Identify rows by a unique string or integer. By default, use the model key or collection key.
     */
    public function keyBy(string|Closure|null $using): static
    {
        $this->rowKey = $using;

        return $this;
    }

    /**
     * Enable selection of matching records. A predicate receives the original row and determines its eligibility.
     */
    public function selectable(bool|Closure $when = true): static
    {
        $this->selectable = $when;

        return $this;
    }

    /**
     * Distinguish datasets that share a table definition and filter values, such as project directories.
     */
    public function selectionScope(string $scope): static
    {
        $this->selectionScope = $scope;

        return $this;
    }

    protected function selectionFingerprint(FilterState $filters): string
    {
        $constraints = [];
        foreach ($filters->visible() as $name => $filter) {
            if ($filters->isApplied($name)) {
                $constraints[$name] = $filters->value($name);
            } elseif ($filter instanceof Filter && $filter->getFallback() !== null) {
                $constraints[$name] = null;
            }
        }

        return hash('sha256', serialize([
            static::class, $this->getSource()::class, $this->queryPrefix, $this->selectionScope, $constraints,
        ]));
    }

    /**
     * Resolve a submitted selection against the current filtered source and row eligibility.
     * Pass the table request with its filter query. Returns original records across all pages.
     *
     * @return LazyCollection<array-key, mixed>
     */
    public function selectedItems(array $selection, ?Request $request = null): LazyCollection
    {
        $request ??= request();
        $filters = $this->filterState($request);
        $mode = $selection['mode'] ?? null;
        $field = $mode === 'all' ? 'except' : 'keys';
        $keys = $selection[$field] ?? null;
        if ($this->selectable === false || ($selection['scope'] ?? null) !== $this->selectionFingerprint($filters)) {
            throw ValidationException::withMessages(['selection' => 'This selection does not belong to the current table and filters.']);
        }
        if (! in_array($mode, ['explicit', 'all'], true) || ! is_array($keys) || ! array_is_list($keys)
            || array_diff(array_keys($selection), ['mode', 'scope', $field]) !== []) {
            throw ValidationException::withMessages(['selection' => 'Invalid selection mode or key list.']);
        }

        $lookup = [];
        foreach ($keys as $key) {
            if (! is_string($key) && ! is_int($key)) {
                throw ValidationException::withMessages(['selection' => 'Selection keys must be strings or integers.']);
            }
            $lookup[$key] = true;
        }

        if ($mode === 'explicit' && $lookup === []) {
            return LazyCollection::empty();
        }

        [$source] = $this->resolveSource($request, $filters);

        return new LazyCollection(function () use ($source, $lookup, $mode) {
            $items = match (true) {
                $mode === 'explicit' && $source instanceof EloquentSource => $source->rowsForKeys(array_keys($lookup), $this->rowKey),
                $source instanceof StreamsRows => $source->rows(),
                default => $source->get()->items,
            };
            foreach ($items as $key => $resource) {
                $id = $this->resolveRowKey($resource, $key);
                $included = $mode === 'explicit' ? isset($lookup[$id]) : ! isset($lookup[$id]);
                if (! $included) {
                    continue;
                }

                if ($this->canSelect($resource)) {
                    yield $id => $resource;
                }

                if ($mode === 'explicit') {
                    unset($lookup[$id]);
                    if ($lookup === []) {
                        return;
                    }
                }
            }
        });
    }

    protected function canSelect(mixed $resource): bool
    {
        return $this->selectable instanceof Closure ? (bool) ($this->selectable)($resource) : $this->selectable;
    }

    protected function resolveRowKey(mixed $resource, int|string $key): int|string
    {
        $id = match (true) {
            $this->rowKey instanceof Closure => ($this->rowKey)($resource),
            is_string($this->rowKey) => data_get($resource, $this->rowKey),
            $resource instanceof Model => $resource->getKey() ?? $key,
            default => $key,
        };

        if (! is_string($id) && ! is_int($id)) {
            throw new LogicException('A table row key must be a string or integer.');
        }

        return $id;
    }

    protected function renderRows(Collection $items, Collection $columns, Request $request): array
    {
        $rows = [];
        $seen = [];
        foreach ($items as $key => $resource) {
            $id = $this->resolveRowKey($resource, $key);
            if ($this->rowKey !== null || $this->selectable !== false || $this->resolvedActions() !== []) {
                if (isset($seen[$id])) {
                    throw new LogicException("Duplicate table row key [{$id}].");
                }
                $seen[$id] = true;
            }

            $row = $this->renderRow($resource, $id, $columns);
            if ($this->highlight !== null && ($highlight = ($this->highlight)($resource)) !== null) {
                $row['highlight'] = $highlight;
            }
            if ($this->resourceMapper !== null) {
                $mapped = ($this->resourceMapper)($resource);
                $row['resource'] = $mapped instanceof JsonResource ? $mapped->resolve($request) : $mapped;
            }
            if ($this->selectable instanceof Closure) {
                $row['selectable'] = $this->canSelect($resource);
            }
            if ($actions = $this->renderActions($request, false, $resource)) {
                $row['actions'] = $actions;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    protected function renderRow(mixed $resource, int|string $key, Collection $columns): array
    {
        return [
            'key' => $key,
            'cells' => $columns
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
        [$result, $filters, $columns, $sortColumn, $direction] = $this->resolveTable($context->request);
        $controls = [];
        if ($this->layoutKey !== null) {
            $controls['layout'] = $this->readLayout($context->request->user(), $columns->keys()->all());
        }
        if ($this->selectable !== false && ($actions = $this->renderActions($context->request, true))) {
            $controls['bulkActions'] = $actions;
        }
        $hasConstraints = false;
        foreach ($filters->visible() as $name => $filter) {
            $field = $this->qualifyQueryField($name);
            $value = $filters->value($name);
            $hasConstraints = $hasConstraints || $filters->isApplied($name) || ($filter instanceof Filter && $filter->getFallback() !== null);
            if ($filter instanceof Search) {
                $controls['search'] = ['field' => $field, 'value' => $value];
            } else {
                $controls['filters'][] = $filter->toView($field, $value);
            }
        }

        $hiddenFields = $filters->submittedHiddenFields();
        if ($hiddenFields !== []) {
            $controls['hiddenFilterFields'] = $hiddenFields;
        }

        if ($result->items->isEmpty()) {
            $controls['emptyState'] = $hasConstraints && $this->sourceHasRows() ? 'results' : 'table';
        }

        return [
            'columns' => $columns
                ->map(function (Column $column, int|string $id) use ($sortColumn, $direction, $result): array {
                    $header = $column->renderHeader((string) $id);
                    if (! $this->sortingDisabled && $column->getSortUsing() !== null) {
                        $header['sorting'] = [
                            'columnField' => $this->qualifyQueryField('sort_by'),
                            'directionField' => $this->qualifyQueryField('sort_direction'),
                            'direction' => $sortColumn === (string) $id ? $direction->value : null,
                            'defaultDirection' => $this->defaultSort === (string) $id ? $this->defaultSortDirection->value : null,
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
            'rows' => $this->renderRows($result->items, $columns, $context->request),
            ...($this->selectable === false ? [] : ['selectable' => true, 'selectionScope' => $this->selectionFingerprint($filters)]),
            'pagination' => $this->renderPagination($result->pagination, $context->request),
            ...$controls,
        ];
    }
}
