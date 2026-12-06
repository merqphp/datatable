<?php

namespace Merq\DataTable\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

abstract class Filter
{
    /**
     * Query parameter name before the table prefix.
     */
    protected string $name;

    /**
     * Application callback for constraining the data source.
     */
    protected ?Closure $using = null;

    /**
     * Create a filter named after its source attribute.
     */
    public function __construct(
        /**
         * Label shown by the filter widget.
         */
        protected string $title,
        /**
         * Source attribute used by the default constraint.
         */
        protected string $attribute,
    ) {
        $this->name = $attribute;
    }

    /**
     * Create a filter for the given title and source attribute.
     */
    public static function make(string $title, string $attribute): static
    {
        return new static($title, $attribute);
    }

    /**
     * Set the name used for this filter in the query string.
     */
    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * Retrieve the query parameter name before any table prefix.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Set the callback that applies this filter to the source.
     */
    public function using(Closure $using): static
    {
        $this->using = $using;

        return $this;
    }

    /**
     * Identify the frontend component that renders the filter.
     */
    abstract public function component(): string;

    /**
     * Normalize the submitted query value for this filter.
     */
    abstract public function resolve(mixed $input): string|array|null;

    /**
     * Apply the custom callback or the filter's built-in constraint.
     */
    public function apply(Builder|Collection $source, string|array $value): Builder|Collection
    {
        if ($this->using !== null) {
            return ($this->using)($source, $value) ?? $source;
        }

        return $this->constrain($source, $value);
    }

    /**
     * Limit the source to records matching the resolved value.
     */
    abstract protected function constrain(Builder|Collection $source, string|array $value): Builder|Collection;

    /**
     * Build the frontend filter definition for the current selection.
     */
    public function toView(string $field, string|array|null $value): array
    {
        return [
            'name' => $this->name,
            'field' => $field,
            'title' => $this->title,
            'component' => $this->component(),
            'value' => $value,
        ];
    }
}
