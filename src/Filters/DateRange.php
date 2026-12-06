<?php

namespace Merq\DataTable\Filters;

use DateTimeInterface;

class DateRange extends Range
{
    /**
     * Identify the date range filter component.
     */
    public function component(): string
    {
        return 'DataTable::Filters/DateRange';
    }

    /**
     * Use date inputs for the comparison values.
     */
    protected function inputType(): string
    {
        return 'date';
    }

    /**
     * Accept calendar dates in YYYY-MM-DD format.
     */
    protected function normalize(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : null;
    }

    /**
     * Extract the calendar date from a date object or timestamp string.
     */
    protected function rowValue(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return is_string($value) ? $this->normalize(substr($value, 0, 10)) : null;
    }
}
