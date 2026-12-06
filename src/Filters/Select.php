<?php

namespace Merq\DataTable\Filters;

use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class Select extends Filter
{
    /**
     * Selectable values mapped to display labels.
     *
     * @var array<int|string, string>
     */
    protected array $options = [];

    /**
     * Whether the filter accepts multiple values.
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

    /**
     * Allow more than one option to be selected.
     */
    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;

        return $this;
    }

    /**
     * Identify the select filter component.
     */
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

    /**
     * Keep records whose attribute matches a selected value.
     */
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

    /**
     * Include the choices and selection mode in the frontend filter definition.
     */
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
