<?php

namespace Merq\DataTable\Columns;

use Merq\DataTable\Column;

class Text extends Column
{
    public function component(): string
    {
        return 'DataTable::Columns/Text';
    }

    public function toView(mixed $value, mixed $resource): array
    {
        return ['value' => $value];
    }
}
