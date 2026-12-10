<?php

namespace Merq\DataTable;

use Illuminate\Http\Request;
use LogicException;
use Merq\DataTable\Filters\Filter;
use Merq\DataTable\Filters\Search;
use Merq\DataTable\Filters\Select;

class FilterState
{
    /**
     * Request being evaluated by this table.
     */
    public readonly Request $request;

    /**
     * @var array<string, bool> Visibility decisions for this request, keyed by filter name.
     */
    protected array $visibility = [];

    /**
     * @var array<string, true> Filters on the current dependency path, in evaluation order.
     */
    protected array $resolving = [];

    /**
     * @var array<string, string|array|null> Normalized selections indexed by unprefixed filter name.
     */
    protected array $values = [];

    /**
     * @param  array<string, Filter|Search>  $definitions
     */
    public function __construct(
        /**
         * @var array<string, Filter|Search> Controls available after the table applies its name restrictions.
         */
        protected array $definitions,
        /**
         * @var array<array-key, mixed> Submitted query parameters, including their table prefixes.
         */
        protected array $query,
        /**
         * Prefix used to read this table's fields from the query string.
         */
        protected string $prefix,
        ?Request $request = null,
    ) {
        $this->request = $request ?? request();
    }

    /**
     * Read a normalized selection by its unprefixed name. Hidden and unknown filters return null.
     */
    public function value(string $name): string|array|null
    {
        if (! $this->isVisible($name)) {
            return null;
        }

        if (! array_key_exists($name, $this->values)) {
            $input = $this->query[$this->prefix.$name] ?? null;
            $filter = $this->definition($name);
            $this->values[$name] = $filter instanceof Search
                ? (is_string($input) ? trim($input) : '')
                : $filter->resolve($input);
        }

        return $this->values[$name];
    }

    private function definition(string $name): Filter|Search
    {
        $filter = $this->definitions[$name];

        if ($filter instanceof Select) {
            $this->definitions[$name] = $filter->withResolvedOptions();
        }

        return $this->definitions[$name];
    }

    /**
     * A visible selection of zero, including the Boolean filter's "No", counts as applied.
     */
    public function isApplied(string $name): bool
    {
        $value = $this->value($name);

        return $value !== null && $value !== [] && $value !== '';
    }

    public function isVisible(string $name): bool
    {
        if (! isset($this->definitions[$name])) {
            return false;
        }
        if (isset($this->visibility[$name])) {
            return $this->visibility[$name];
        }
        if (isset($this->resolving[$name])) {
            throw new LogicException('Circular filter dependency: '.implode(' -> ', [...array_keys($this->resolving), $name]).'.');
        }

        $this->resolving[$name] = true;
        try {
            $filter = $this->definitions[$name];

            return $this->visibility[$name] = $filter instanceof Search || $filter->shouldDisplay($this);
        } finally {
            unset($this->resolving[$name]);
        }
    }

    /**
     * Include previously submitted hidden selections when the reader clears all filters.
     *
     * @return list<string>
     */
    public function submittedHiddenFields(): array
    {
        $fields = [];
        foreach ($this->definitions as $name => $filter) {
            $field = $this->prefix.$name;
            if (array_key_exists($field, $this->query) && ! $this->isVisible($name)) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    /**
     * @return iterable<string, Filter|Search>
     */
    public function visible(): iterable
    {
        foreach ($this->definitions as $name => $filter) {
            if ($this->isVisible($name)) {
                yield $name => $this->definition($name);
            }
        }
    }
}
