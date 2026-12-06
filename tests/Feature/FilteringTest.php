<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Merq\DataTable\Filters\Select;
use Merq\DataTable\Table;
use Merq\DataTable\Tests\Fixtures\Models\Customer;

it('combines scoped search and multiple filters before pagination', function (string $adapter) {
    $rows = [
        ['id' => 1, 'name' => 'Blue!_%', 'sku' => 'x1', 'status' => 'open', 'group_id' => 0],
        ['id' => 2, 'name' => 'Green', 'sku' => 'BLUE-2', 'status' => 'closed', 'group_id' => 0],
        ['id' => 3, 'name' => 'Blue', 'sku' => 'x3', 'status' => 'draft', 'group_id' => 0],
        ['id' => 4, 'name' => 'Blue', 'sku' => 'x4', 'status' => 'open', 'group_id' => 1],
        ['id' => 5, 'name' => 'Other', 'sku' => 'x5', 'status' => 'open', 'group_id' => 0],
    ];
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('sku');
        $table->string('status');
        $table->integer('group_id');
    });
    Customer::query()->insert($rows);
    $source = match ($adapter) {
        'eloquent' => Customer::query()->orderBy('id'),
        'collection' => collect($rows),
        'array' => $rows,
    };
    $table = Table::make($source)->searchable(['name', 'sku'])->withQueryPrefix('products_')
        ->withFilters([
            Select::make('Status', 'status')->options(['open' => 'Open', 'closed' => 'Closed'])->multiple(),
            Select::make('Group', 'group_id')->name('group')->options([0 => 'Zero', 1 => 'One']),
        ])->perPageOptions([1, 5]);

    $result = $table->getResult(Request::create('/', 'GET', [
        'products_search' => ' bLuE ', 'products_status' => ['open', 'closed', 'unknown', 'open'],
        'products_group' => '0', 'products_page' => 2, 'search' => 'ignored',
    ]));
    expect($result->items->pluck('id')->all())->toBe([2])
        ->and($result->pagination->total)->toBe(2);

    $table->paginate(false);
    expect($table->getResult(Request::create('/', 'GET', ['products_search' => '!_%']))->items->pluck('id')->all())->toBe([1])
        ->and($table->getResult(Request::create('/', 'GET', [
            'products_group' => ['0'], 'products_search' => ['nested'], 'products_status' => ['unknown'],
        ]))->items)->toHaveCount(5);
})->with(['eloquent', 'collection', 'array']);

it('accepts table-defined filters and custom constraints while preserving source keys', function () {
    $table = new class extends Table
    {
        /**
         * Define the stock constraint used by this test table.
         */
        public function filters(): array
        {
            return [Select::make('Availability', 'stock')->options(['yes' => 'In stock'])
                ->using(fn (Collection $rows) => $rows->where('stock', '>', 0))];
        }
    };
    $table->setSource([
        'first' => ['code' => 'AX', 'stock' => 0],
        'second' => ['code' => 'BX', 'stock' => 2],
        'third' => ['code' => 'BXY', 'stock' => 3],
    ])->searchable(fn (Collection $rows, string $term) => $rows->where('code', $term));

    expect($table->getResult(Request::create('/?stock=yes&search=BX'))->items->keys()->all())->toBe(['second'])
        ->and($table->getResult(Request::create('/'))->items)->toHaveCount(3);
});
