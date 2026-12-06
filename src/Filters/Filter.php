<?php

namespace Merq\DataTable\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder as ScoutBuilder;
use Laravel\Scout\Engines\DatabaseEngine;
use LogicException;
use Merq\DataTable\Concerns\HasDisplayCondition;

abstract class Filter
{
    use HasDisplayCondition;

    protected const CONTROL = 'custom';

    /**
     * Unprefixed name used in requests and filter dependencies.
     */
    protected string $name;

    /**
     * Optional callback that receives the source and the normalized selection.
     */
    protected ?Closure $using = null;

    /**
     * @var Closure|null Constraint applied when this visible filter has no valid selection.
     */
    protected ?Closure $fallback = null;

    /**
     * Create a filter named after its source attribute.
     */
    public function __construct(
        /**
         * Label shown on the filter control.
         */
        protected string $title,
        /**
         * Source attribute used by the built-in filter constraint.
         */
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
     * Return the filtered collection or modify the Eloquent or Scout builder in place.
     */
    public function using(Closure $using): static
    {
        $this->using = $using;

        return $this;
    }

    /**
     * Constrain the source while the filter is empty. The widget remains clear.
     * Return a collection or modify the Eloquent or Scout builder in place.
     */
    public function fallback(?Closure $using): static
    {
        $this->fallback = $using;

        return $this;
    }

    public function getFallback(): ?Closure
    {
        return $this->fallback;
    }

    /**
     * Initial model for a custom widget when its query field is absent or cleared.
     * Return null from resolve() when the input represents this empty state.
     */
    public function defaultValue(): string|array|null
    {
        return null;
    }

    abstract public function component(): string;

    /**
     * Normalize the submitted query value for this filter.
     */
    abstract public function resolve(mixed $input): string|array|null;

    /**
     * Apply the custom callback or the filter's built-in constraint.
     */
    public function apply(Builder|ScoutBuilder|Collection $source, string|array $value): Builder|ScoutBuilder|Collection
    {
        if ($this->using !== null) {
            return ($this->using)($source, $value) ?? $source;
        }

        if ($source instanceof ScoutBuilder) {
            if ($source->model->searchableUsing() instanceof DatabaseEngine) {
                $previous = $source->queryCallback;

                return $source->query(function (Builder $query) use ($previous, $value) {
                    if ($previous !== null) {
                        $previous($query);
                    }
                    $this->constrain($query, $value);
                });
            }

            return $this->constrainScout($source, $value);
        }

        return $this->constrain($source, $value);
    }

    abstract protected function constrain(Builder|Collection $source, string|array $value): Builder|Collection;

    protected function constrainScout(ScoutBuilder $source, string|array $value): ScoutBuilder
    {
        throw new LogicException("Define a Scout constraint with using() for filter [{$this->name}].");
    }

    public function toView(string $field, string|array|null $value): array
    {
        return [
            'kind' => static::CONTROL,
            'name' => $this->name,
            'field' => $field,
            'title' => $this->title,
            'component' => $this->component(),
            'value' => $value,
            ...(($default = $this->defaultValue()) !== null ? ['defaultValue' => $default] : []),
        ];
    }
}
