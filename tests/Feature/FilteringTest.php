<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Inertia\PropertyContext;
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

it('disables configured search independently of the remaining filters', function () {
    $table = Table::make([
        1 => ['name' => 'Ada', 'team' => 'A'],
        2 => ['name' => 'Ben', 'team' => 'A'],
        3 => ['name' => 'Cy', 'team' => 'B'],
    ])->searchable(['name'])->withQueryPrefix('staff_')
        ->addFilter(Select::make('Team', 'team')->options(['A' => 'A', 'B' => 'B']));
    $request = Request::create('/?staff_search=Ada&staff_team=A');
    $render = fn () => $table->toInertiaProperty(new PropertyContext('staff', [], $request));

    expect(array_column($render()['rows'], 'key'))->toBe([1]);

    $table->withoutSearch();
    $view = $render();
    expect($view)->not->toHaveKey('search')
        ->and(array_column($view['rows'], 'key'))->toBe([1, 2]);

    $table->searchable(['name']);
    expect(array_column($render()['rows'], 'key'))->toBe([1]);
});

it('resolves lazy select choices once per visible request for validation and rendering', function () {
    $calls = 0;
    $key = 'first';
    $filter = Select::make('Team', 'team')->options(function () use (&$calls, &$key) {
        $calls++;

        return collect([$key => strtoupper($key)]);
    });
    $table = Table::make([['team' => 'first'], ['team' => 'second']])->addFilter($filter);
    $render = fn ($key) => $table->toInertiaProperty(new PropertyContext('table', [], Request::create('/?team='.$key)));
    $filter->displayWhen(false);
    expect($render('first')['rows'])->toHaveCount(2)->and($calls)->toBe(0);
    $filter->displayWhen(true);
    expect($render('first')['rows'])->toHaveCount(1)->and($calls)->toBe(1);
    $key = 'second';
    $result = $render('first');
    expect($result['filters'][0]['options'])->toBe([['value' => 'second', 'label' => 'SECOND']])
        ->and($result['filters'][0]['value'])->toBeNull()
        ->and($result['rows'])->toHaveCount(2)
        ->and($calls)->toBe(2);

    $filter->options(collect(['first' => 'First']));
    expect($render('first')['filters'][0]['value'])->toBe('first')->and($calls)->toBe(2);
});
