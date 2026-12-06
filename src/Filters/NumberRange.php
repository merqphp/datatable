<?php

namespace Merq\DataTable\Filters;

class NumberRange extends Range
{
    /**
     * Identify the numeric range filter component.
     */
    public function component(): string
    {
        return 'DataTable::Filters/NumberRange';
    }

    /**
     * Use numeric inputs for the comparison values.
     */
    protected function inputType(): string
    {
        return 'number';
    }

    /**
     * Accept finite numeric values and trim surrounding whitespace.
     */
    protected function normalize(mixed $value): ?string
    {
        return is_numeric($value) && is_finite((float) $value) ? trim((string) $value) : null;
    }
}
