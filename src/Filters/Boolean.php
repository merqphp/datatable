<?php

namespace Merq\DataTable\Filters;

class Boolean extends Select
{
    /**
     * Choices for true and false attribute values.
     */
    protected array $options = [1 => 'Yes', 0 => 'No'];
}
