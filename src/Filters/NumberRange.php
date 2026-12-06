<?php

namespace Merq\DataTable\Filters;

class NumberRange extends Range
{
    public function component(): string
    {
        return 'DataTable::Filters/NumberRange';
    }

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
