<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Inertia\PropertyContext;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\SortDirection;
use Merq\DataTable\Table;
use Merq\DataTable\Tests\Fixtures\Models\Customer;

it('orders the filtered source before paging and restores its original order when cleared', function (string $adapter) {
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });
    $rows = [
        ['id' => 1, 'name' => 'Team B'],
        ['id' => 2, 'name' => 'Team C'],
        ['id' => 3, 'name' => 'Team A'],
        ['id' => 4, 'name' => 'Other'],
    ];
    Customer::query()->insert($rows);
    $source = match ($adapter) {
        'eloquent' => Customer::query()->orderBy('id'),
        'collection' => collect($rows)->keyBy('id'),
        'array' => array_column($rows, null, 'id'),
    };
    $table = Table::make($source)->withQueryPrefix('t_')->perPageOptions([1])
        ->searchable(['name'])->withColumns([
            Text::make('Label', fn ($row) => data_get($row, 'name'))->name('label')->sortable('name'),
            Text::make('ID')->name('id'),
        ]);

    $first = fn (array $query) => $table->getResult(Request::create('/', 'GET', [
        't_search' => 'Team', 'sort_by' => 'id', ...$query,
    ]))->items->pluck('id')->first();

    expect($first(['t_sort_by' => 'label', 't_sort_direction' => 'asc']))->toBe(3)
        ->and($first(['t_sort_by' => 'label', 't_sort_direction' => 'desc']))->toBe(2)
        ->and($first(['t_sort_by' => 'label', 't_sort_direction' => 'asc', 't_page' => 2]))->toBe(1)
        ->and($first([]))->toBe(1);

    $table->defaultSort('label', SortDirection::Descending);
    expect($first([]))->toBe(2)
        ->and($first(['t_sort_by' => 'id', 't_sort_direction' => 'asc']))->toBe(2)
        ->and($first(['t_sort_by' => ['label'], 't_sort_direction' => 'asc']))->toBe(2)
        ->and($first(['t_sort_by' => 'label', 't_sort_direction' => 'invalid']))->toBe(2)
        ->and($first(['t_sort_by' => 'label', 't_sort_direction' => ['asc']]))->toBe(2);
})->with(['eloquent', 'collection', 'array']);

it('keeps the original cell and sort attribute when a heading changes', function (bool $sortFirst) {
    $column = Text::make('Email')->name('contact');
    if ($sortFirst) {
        $column->sortable()->title('Work email');
    } else {
        $column->title('Work email')->sortable();
    }

    $table = Table::make([
        ['email' => 'b@example.com', 'work_email' => 'x@example.com'],
        ['email' => 'a@example.com', 'work_email' => 'y@example.com'],
    ])->addColumn($column)->defaultSort('contact');
    $view = $table->toInertiaProperty(new PropertyContext('users', [], Request::create('/')));

    expect($view['columns'][0]['title'])->toBe('Work email')
        ->and($view['rows'][0]['cells'][0]['props']->value)->toBe('a@example.com');
})->with([false, true]);

it('accepts a custom source order and preserves collection row keys', function () {
    $table = Table::make(['long' => ['name' => 'Long'], 'short' => ['name' => 'A']])
        ->addColumn(Text::make('Name')->name('size')->sortable(
            fn (Collection $rows, SortDirection $direction) => $rows->sortBy(fn ($row) => strlen($row['name']), SORT_REGULAR, $direction === SortDirection::Descending),
        ))->defaultSort('size');
    expect($table->getItems()->keys()->all())->toBe(['short', 'long']);
});

it('overrides or suspends ordering on an existing table without losing its definitions', function () {
    $table = Table::make([['id' => 2], ['id' => 3], ['id' => 1]])
        ->addColumn(Text::make('ID', 'id')->name('id')->sortable())
        ->defaultSort(fn (Collection $rows) => $rows->sortByDesc('id'))->keyBy('id');
    $render = fn ($query = '') => $table->toInertiaProperty(new PropertyContext('table', [], Request::create('/'.$query)));
    $query = '?sort_by=id&sort_direction=asc';

    expect(array_column($render()['rows'], 'key'))->toBe([3, 2, 1])
        ->and(array_column($render($query)['rows'], 'key'))->toBe([1, 2, 3])
        ->and($render()['columns'][0]['sorting']['direction'])->toBeNull();

    $table->withoutSorting();
    expect(array_column($render($query)['rows'], 'key'))->toBe([2, 3, 1])
        ->and($render()['columns'][0])->not->toHaveKey('sorting');

    $table->withoutSorting(false)->defaultSort('id', SortDirection::Descending);
    $table->column('id')->withoutSorting();
    expect(array_column($render($query)['rows'], 'key'))->toBe([2, 3, 1])
        ->and($render()['columns'][0])->not->toHaveKey('sorting');

    $table->column('id')->withoutSorting(false);
    expect(array_column($render()['rows'], 'key'))->toBe([3, 2, 1])
        ->and($render()['columns'][0]['sorting']['direction'])->toBe('desc');
});
