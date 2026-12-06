<?php

namespace Merq\DataTable\Filters;

use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder as ScoutBuilder;

class Select extends Filter
{
    /**
     * @var array<int|string, string>
     */
    protected array $options = [];

    /**
     * Accept a list of option keys when enabled, or one key otherwise.
     */
    protected bool $multiple = false;

    /**
     * Set the available values and their display labels.
     *
     * @param  array<int|string, string>  $options
     */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;

        return $this;
    }

    public function component(): string
    {
        return 'DataTable::Filters/Select';
    }

    /**
     * Normalize URL values against the options defined by the application.
     */
    public function resolve(mixed $input): string|array|null
    {
        $selection = [];
        foreach (is_array($input) ? $input : [$input] as $value) {
            if ((is_string($value) || is_int($value)) && $value !== '' && array_key_exists($value, $this->options)) {
                $selection[] = (string) $value;
            }
        }

        return $this->multiple
            ? array_values(array_unique($selection))
            : (is_array($input) ? null : ($selection[0] ?? null));
    }

    protected function constrain(Builder|Collection $source, string|array $value): Builder|Collection
    {
        $values = (array) $value;
        if ($source instanceof Builder) {
            return $source->whereIn($this->attribute, $values);
        }

        return $source->filter(function ($item) use ($values) {
            $attribute = data_get($item, $this->attribute);
            if ($attribute instanceof BackedEnum) {
                $attribute = $attribute->value;
            }

            if (is_bool($attribute)) {
                $attribute = (int) $attribute;
            }

            return is_scalar($attribute) && in_array((string) $attribute, $values, true);
        });
    }

    protected function constrainScout(ScoutBuilder $source, string|array $value): ScoutBuilder
    {
        $values = $this->scoutValues((array) $value);
        if (count($values) === 1) {
            return $source->where($this->attribute, $values[0]);
        }

        if (isset($source->whereIns[$this->attribute])) {
            $values = array_values(array_intersect($source->whereIns[$this->attribute], $values));
        }

        return $source->whereIn($this->attribute, $values);
    }

    protected function scoutValues(array $values): array
    {
        return array_keys(array_intersect_key($this->options, array_flip($values)));
    }

    public function toView(string $field, string|array|null $value): array
    {
        $options = [];
        foreach ($this->options as $key => $label) {
            $options[] = ['value' => (string) $key, 'label' => $label];
        }

        return [
            ...parent::toView($field, $value),
            'multiple' => $this->multiple,
            'options' => $options,
        ];
    }
}
