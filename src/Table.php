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
use LogicException;
use Merq\DataTable\Contracts\Filterable;
use Merq\DataTable\Contracts\Paginatable;
use Merq\DataTable\Contracts\Source;
use Merq\DataTable\Contracts\Sortable;
use Merq\DataTable\Filters\Search;
use Merq\DataTable\Filters\Filter;
use Merq\DataTable\Sources\CollectionSource;
use Merq\DataTable\Sources\EloquentSource;

class Table implements ProvidesInertiaProperty
{
    use Conditionable;

    /**
     * Resolved source of table data.
     */
    protected ?Source $source = null;

    /**
     * Resolved collection of table columns.
     */
    protected ?ColumnCollection $columns = null;

    /**
     * Pagination preference, with null selecting the source capability.
     */
    protected ?bool $paginate = null;

    /**
     * Available numbers of rows per page.
     *
     * @var list<int>
     */
    protected array $perPageOptions = [25, 50, 100];

    /**
     * Default page size, falling back to the first available option.
     */
    protected ?int $defaultPerPage = null;

    /**
     * Prefix separating this table's query parameters from other tables.
     */
    protected ?string $queryPrefix = null;

    /**
     * Search definition for this table.
     */
    protected ?Search $search = null;

    /**
     * Filters indexed by name after the table definition is resolved.
     *
     * @var array<string, Filter>|null
     */
    protected ?array $filterDefinitions = null;

    /**
     * Filters registered in addition to the table definition.
     *
     * @var list<Filter>
     */
    protected array $additionalFilters = [];

    /**
     * Name of the column used when no valid sort is requested.
     */
    protected ?string $defaultSortColumn = null;

    /**
     * Direction used for the default sort column.
     */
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
        /**
         * Column definitions used to validate the requested order.
         */
        $columns = $this->getColumns()->all();
        if ($this->defaultSortColumn !== null && $columns->get($this->defaultSortColumn)?->getSortUsing() === null) {
            throw new LogicException('The default sort column must exist and be sortable.');
        }

        $query = $request->query();

        /**
         * Requested column identifier before validation.
         */
        $id = $query[$this->qualifyQueryField('sort_by')] ?? null;

        /**
         * Requested direction before validation.
         */
        $direction = $query[$this->qualifyQueryField('sort_direction')] ?? null;
        if (is_string($id) && $columns->get($id)?->getSortUsing() !== null && in_array($direction, ['asc', 'desc'], true)) {
            return [$id, $direction];
        }

        return [$this->defaultSortColumn, $this->defaultSortDirection];
    }

    /**
     * Search the given attributes or use a custom search callback.
     *
     * @param  list<string>|Closure  $attributes
     */
    public function searchable(array|Closure $attributes): static
    {
        $this->search = $attributes === [] ? null : new Search($attributes);

        return $this;
    }

    /**
     * Define the filters available on this table.
     *
     * @return array<array-key, Filter|null>
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * Register a filter for this table instance.
     */
    public function filter(Filter $filter): static
    {
        $this->additionalFilters[] = $filter;
        $this->filterDefinitions = null;

        return $this;
    }

    /**
     * Register the supplied filters in order.
     */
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
     * Retrieve the configured filters by name.
     *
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
     * Resolve the configured controls against this request's query.
     */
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
            if (! preg_match('/^[a-zA-Z0-9_-]+$/D', $name) || in_array($name, ['page', 'limit', 'search', 'sort_by', 'sort_direction'], true)) {
                throw new InvalidArgumentException("Invalid filter name [{$name}].");
            }

            $field = $this->qualifyQueryField($name);
            yield [$filter, $field, $filter->resolve($query[$field] ?? null)];
        }
    }

    /**
     * Create a table instance with an optional data source.
     */
    public static function make(Source|Builder|Collection|array|null $source = null): static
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
    public function source(): Source|Builder|Collection|array|null
    {
        return null;
    }

    /**
     * Set the data source, adapting builders, collections and arrays.
     */
    public function setSource(Source|Builder|Collection|array $source): static
    {
        $this->source = match (true) {
            $source instanceof Source => $source,
            $source instanceof Builder => new EloquentSource($source),
            default => new CollectionSource($source),
        };

        return $this;
    }

    /**
     * Retrieve the data source, resolving the defined source when needed.
     */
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
     * Retrieve the source result using the current pagination request.
     */
    public function getResult(?Request $request = null): SourceResult
    {
        $request ??= request();
        $source = $this->getSource();

        foreach ($this->filterValues($request) as [$filter, , $value]) {
            if ($value === null || $value === [] || $value === '') {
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

        if (! ($this->paginate ?? $source instanceof Paginatable)) {
            return $source->get();
        }

        if (! $source instanceof Paginatable) {
            throw new LogicException('The table source must implement Paginatable to enable pagination.');
        }

        $defaultPerPage = $this->getDefaultPerPage();
        $perPage = $this->resolvePositiveInteger($request->query($this->qualifyQueryField('limit')));
        $page = $this->resolvePositiveInteger($request->query($this->qualifyQueryField('page'))) ?? 1;

        return $source->paginate(
            $perPage !== null && in_array($perPage, $this->getPerPageOptions(), true) ? $perPage : $defaultPerPage,
            $page,
        );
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
     * Enable, disable or automatically select source pagination.
     */
    public function paginate(?bool $paginate = true): static
    {
        $this->paginate = $paginate;

        return $this;
    }

    /**
     * Set the default number of rows per page.
     */
    public function defaultPerPage(?int $perPage = null): static
    {
        if ($perPage !== null && $perPage < 1) {
            throw new InvalidArgumentException('The default page size must be positive.');
        }

        $this->defaultPerPage = $perPage;

        return $this;
    }

    /**
     * Set allowed page sizes, or an empty list for a fixed page size.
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

    /**
     * Retrieve the default page size.
     */
    public function getDefaultPerPage(): int
    {
        $perPage = $this->defaultPerPage ?? ($this->perPageOptions[0] ?? 25);

        if ($perPage < 1) {
            throw new InvalidArgumentException('The default page size must be positive.');
        }

        return $perPage;
    }

    /**
     * Retrieve allowed page sizes, including a custom default when selectable.
     *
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

    /**
     * Qualify a query parameter used by this table.
     */
    protected function qualifyQueryField(string $field): string
    {
        return ($this->queryPrefix ?? '').$field;
    }

    /**
     * Resolve a positive integer without coercing malformed request values.
     */
    protected function resolvePositiveInteger(mixed $value): ?int
    {
        if (! is_int($value) && ! is_string($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $integer === false ? null : $integer;
    }

    /**
     * Define the table columns.
     *
     * @return array<array-key, Column|null>|Collection<array-key, Column|null>|ColumnCollection
     */
    public function columns(): array|Collection|ColumnCollection
    {
        return [];
    }

    /**
     * Retrieve the columns, resolving the definition when needed.
     */
    public function getColumns(): ColumnCollection
    {
        if ($this->columns === null) {
            $columns = $this->columns();

            $this->columns = $columns instanceof ColumnCollection ? $columns : ColumnCollection::of($columns);
        }

        return $this->columns;
    }

    /**
     * Add a column to the table.
     */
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

    /**
     * Build a row from its resource and source key.
     */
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

    /**
     * Build pagination state and navigation URLs for the frontend.
     */
    protected function renderPagination(?Pagination $pagination, Request $request): ?array
    {
        if ($pagination === null) {
            return null;
        }

        $pageName = $this->qualifyQueryField('page');
        $perPageName = $this->qualifyQueryField('limit');
        $url = fn (int $page): string => $request->fullUrlWithQuery([
            $pageName => $page,
            $perPageName => $pagination->perPage,
        ]);

        return [
            'currentPage' => $pagination->currentPage,
            'lastPage' => $pagination->lastPage,
            'perPage' => $pagination->perPage,
            'perPageOptions' => $this->getPerPageOptions(),
            'total' => $pagination->total,
            'from' => $pagination->total === 0 ? null : ($pagination->currentPage - 1) * $pagination->perPage + 1,
            'to' => $pagination->total === 0 ? null : min($pagination->currentPage * $pagination->perPage, $pagination->total),
            'pageName' => $pageName,
            'perPageName' => $perPageName,
            'firstPageUrl' => $pagination->currentPage > 1 ? $url(1) : null,
            'prevPageUrl' => $pagination->currentPage > 1 ? $url($pagination->currentPage - 1) : null,
            'nextPageUrl' => $pagination->currentPage < $pagination->lastPage ? $url($pagination->currentPage + 1) : null,
            'lastPageUrl' => $pagination->currentPage < $pagination->lastPage ? $url($pagination->lastPage) : null,
        ];
    }

    /**
     * Build the table when Inertia resolves the property.
     */
    public function toInertiaProperty(PropertyContext $context): array
    {
        $result = $this->getResult($context->request);
        [$sortColumn, $direction] = $this->resolveSort($context->request);
        $controls = [];
        foreach ($this->filterValues($context->request) as [$filter, $field, $value]) {
            if ($filter instanceof Search) {
                $controls['search'] = ['field' => $field, 'value' => $value];
            } else {
                $controls['filters'][] = $filter->toView($field, $value);
            }
        }

        return [
            'columns' => $this->getColumns()->all()
                ->map(function (Column $column, int|string $id) use ($sortColumn, $direction): array {
                    $header = $column->renderHeader((string) $id);
                    if ($column->getSortUsing() !== null) {
                        $header['sorting'] = [
                            'columnField' => $this->qualifyQueryField('sort_by'),
                            'directionField' => $this->qualifyQueryField('sort_direction'),
                            'direction' => $sortColumn === (string) $id ? $direction : null,
                            'defaultDirection' => $this->defaultSortColumn === (string) $id ? $this->defaultSortDirection : null,
                        ];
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
