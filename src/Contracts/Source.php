<?php

namespace Merq\DataTable\Contracts;

use Merq\DataTable\SourceResult;

interface Source
{
    public function get(): SourceResult;
}
