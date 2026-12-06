<?php

namespace Merq\DataTable\Contracts;

use Merq\DataTable\SourceResult;

interface Paginatable
{
    public function paginate(int $perPage, int $page = 1): SourceResult;
}
