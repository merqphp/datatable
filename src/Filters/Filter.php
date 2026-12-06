<?php

namespace Merq\DataTable\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

abstract class Filter
{
    protected string $name;

    protected ?Closure $using = null;

    /**
     * Create a filter named after its source attribute.
     */
    public function __construct(
        protected string $title,
        protected string $attribute,
    ) {
        $this->name = $attribute;
    }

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

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * The callback receives the source and the resolved filter value.
     * Return the filtered collection or modify the Eloquent builder in place.
     */
    public function using(Closure $using): static
    {
        $this->using = $using;

        return $this;
    }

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

    abstract protected function constrain(Builder|Collection $source, string|array $value): Builder|Collection;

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
