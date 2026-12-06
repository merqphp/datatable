<?php

namespace Merq\DataTable\Contracts;

interface StreamsRows extends Source
{
    /**
     * Iterate the complete matching source, retaining the keys used to identify its rows.
     */
    public function rows(): iterable;
}
