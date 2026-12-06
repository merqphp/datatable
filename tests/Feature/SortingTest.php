<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Table;
use Merq\DataTable\Tests\Fixtures\Models\Customer;

it('orders the filtered source before paging and restores its original order when cleared', function (string $adapter) {
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });
    /**
     * Directory records whose alphabetical order differs from insertion order.
     */
    $rows = [
        ['id' => 1, 'name' => 'Team B'],
        ['id' => 2, 'name' => 'Team C'],
        ['id' => 3, 'name' => 'Team A'],
        ['id' => 4, 'name' => 'Other'],
    ];
    Customer::query()->insert($rows);
    /**
     * Source adapter under test.
     */
    $source = match ($adapter) {
        'eloquent' => Customer::query()->orderBy('id'),
        'collection' => collect($rows)->keyBy('id'),
        'array' => array_column($rows, null, 'id'),
    };
    /**
     * Table with a scoped sort and one record per page.
     */
    $table = Table::make($source)->withQueryPrefix('t_')->perPageOptions([1])
        ->searchable(['name'])->withColumns([
            Text::make('Label', fn ($row) => data_get($row, 'name'))->name('label')->sortable('name'),
            Text::make('ID')->name('id'),
        ]);

    /**
     * Retrieve the first matching ID for the requested sort and page.
     */
    $first = fn (array $query) => $table->getResult(Request::create('/', 'GET', [
        't_search' => 'Team', 'sort_by' => 'id', ...$query,
    ]))->items->pluck('id')->first();

    expect($first(['t_sort_by' => 'label', 't_sort_direction' => 'asc']))->toBe(3)
        ->and($first(['t_sort_by' => 'label', 't_sort_direction' => 'desc']))->toBe(2)
        ->and($first(['t_sort_by' => 'label', 't_sort_direction' => 'asc', 't_page' => 2]))->toBe(1)
        ->and($first([]))->toBe(1);

    $table->defaultSort('label', 'desc');
    expect($first([]))->toBe(2)
        ->and($first(['t_sort_by' => 'id', 't_sort_direction' => 'asc']))->toBe(2)
        ->and($first(['t_sort_by' => ['label'], 't_sort_direction' => 'asc']))->toBe(2)
        ->and($first(['t_sort_by' => 'label', 't_sort_direction' => ['asc']]))->toBe(2);
})->with(['eloquent', 'collection', 'array']);

it('accepts a custom source order and preserves collection row keys', function () {
    /**
     * Table ordered by display name length while retaining the original keys.
     */
    $table = Table::make(['long' => ['name' => 'Long'], 'short' => ['name' => 'A']])
        ->column(Text::make('Name')->name('size')->sortable(
            fn (Collection $rows, string $direction) => $rows->sortBy(fn ($row) => strlen($row['name']), SORT_REGULAR, $direction === 'desc'),
        ))->defaultSort('size');
    expect($table->getItems()->keys()->all())->toBe(['short', 'long']);
});
