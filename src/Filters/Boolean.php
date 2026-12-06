<?php

namespace Merq\DataTable\Filters;

class Boolean extends Select
{
    /**
     * @var array<int, string> Labels for the true and false selections.
     */
    protected array $options = [1 => 'Yes', 0 => 'No'];

    protected function scoutValues(array $values): array
    {
        return array_map(fn ($value) => (bool) $value, $values);
    }
}
