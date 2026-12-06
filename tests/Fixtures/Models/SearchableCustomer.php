<?php

namespace Merq\DataTable\Tests\Fixtures\Models;

use Laravel\Scout\Searchable;

class SearchableCustomer extends Customer
{
    use Searchable;

    /**
     * @var string Model table shared with the non-Scout customer fixture.
     */
    protected $table = 'customers';

    public function toSearchableArray(): array
    {
        return ['name' => $this->name];
    }
}
