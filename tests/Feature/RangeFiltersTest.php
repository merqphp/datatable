<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Merq\DataTable\Filters\Boolean;
use Merq\DataTable\Filters\DateRange;
use Merq\DataTable\Filters\NumberRange;
use Merq\DataTable\Table;
use Merq\DataTable\Tests\Fixtures\Models\Customer;

it('applies inclusive, open-ended and combined ranges on each source', function (string $adapter) {
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->boolean('active');
        $table->decimal('balance')->nullable();
        $table->dateTime('joined')->nullable();
    });

    $rows = [
        ['id' => 1, 'active' => false, 'balance' => -5.5, 'joined' => '2024-02-28 23:59:59'],
        ['id' => 2, 'active' => false, 'balance' => 0, 'joined' => '2024-02-29 23:59:59'],
        ['id' => 3, 'active' => true, 'balance' => 1.5, 'joined' => '2024-03-01 00:00:00'],
        ['id' => 4, 'active' => false, 'balance' => null, 'joined' => null],
    ];

    Customer::query()->insert($rows);
    $table = Table::make(match ($adapter) {
        'eloquent' => Customer::query()->orderBy('id'),
        'collection' => collect($rows),
        'array' => $rows,
    })->withFilters([
        Boolean::make('Active', 'active'),
        NumberRange::make('Balance', 'balance'),
        DateRange::make('Joined', 'joined'),
    ])->withQueryPrefix('table_');

    $ids = fn (array $query) => $table->getResult(Request::create('/', 'GET', $query))->items->pluck('id')->all();
    expect($ids(['table_balance' => ['from' => '-5.5', 'to' => '0']]))->toBe([1, 2])
        ->and($ids(['table_balance' => ['from' => '0']]))->toBe([2, 3])
        ->and($ids(['table_joined' => ['to' => '2024-02-29']]))->toBe([1, 2])
        ->and($ids(['table_joined' => ['from' => '2024-02-29'], 'table_active' => '0']))->toBe([2])
        ->and($ids(['table_balance' => ['from' => 2, 'to' => 1]]))->toBe([])
        ->and($ids(['table_balance' => ['from' => ['invalid'], 'to' => '0']]))->toBe([1, 2])
        ->and($ids(['table_joined' => ['to' => '2024-02-30'], 'table_balance' => 'bad']))->toBe([1, 2, 3, 4]);

    foreach (['balance' => '0', 'joined' => '2024-02-29'] as $field => $boundary) {
        $key = 'table_'.$field;
        foreach (['lt' => [1], 'lte' => [1, 2], 'eq' => [2], 'gte' => [2, 3], 'gt' => [3]] as $operator => $matches) {
            expect($ids([$key => ['operator' => $operator, 'value' => $boundary]]))->toBe($matches);
        }

        $bounds = ['from' => $boundary, 'to' => $boundary];
        expect($ids([$key => ['operator' => 'between', ...$bounds]]))->toBe([2])
            ->and($ids([$key => ['operator' => 'notBetween', ...$bounds]]))->toBe([1, 3])
            ->and($ids(['table_active' => '0', $key => ['operator' => 'notBetween', ...$bounds]]))->toBe([1])
            ->and($ids([$key => ['operator' => 'notBetween', 'to' => $boundary]]))->toBe([3])
            ->and($ids([$key => ['operator' => 'notBetween', 'from' => $boundary]]))->toBe([1])
            ->and($ids([$key => ['operator' => 'gt', 'from' => $boundary]]))->toBe([1, 2, 3, 4])
            ->and($ids([$key => ['operator' => 'unknown', ...$bounds]]))->toBe([1, 2, 3, 4]);
    }
})->with(['eloquent', 'collection', 'array']);

it('rejects reversed date intervals and accepts same-day and open bounds', function () {
    $filter = DateRange::make('Joined', 'joined');
    foreach (['between', 'notBetween'] as $operator) {
        expect($filter->resolve(['operator' => $operator, 'from' => '2026-12-10', 'to' => '2026-12-01']))->toBeNull()
            ->and($filter->resolve(['operator' => $operator, 'from' => '2026-12-10', 'to' => '2026-12-10']))->not->toBeNull()
            ->and($filter->resolve(['operator' => $operator, 'from' => '2026-12-10']))->not->toBeNull();
    }
});

it('filters grouped Eloquent aggregates before counting and paginating', function (bool $expression) {
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->integer('team');
        $table->decimal('amount');
    });
    Customer::query()->insert([
        ['team' => 1, 'amount' => 1], ['team' => 1, 'amount' => 1.5],
        ['team' => 2, 'amount' => 5], ['team' => 3, 'amount' => 8],
    ]);
    $table = Table::make(Customer::query()->selectRaw('team, sum(amount) as total')->groupBy('team')->orderBy('team'))
        ->addFilter(NumberRange::make('Total', 'total')->having($expression ? DB::raw('sum(amount)') : true))->perPageOptions([1]);
    foreach ([
        [['operator' => 'eq', 'value' => '2.5'], 1, 1],
        [['operator' => 'gte', 'value' => '5'], 2, 2],
        [['operator' => 'gt', 'value' => '5'], 1, 3],
        [['operator' => 'lt', 'value' => '5'], 1, 1],
        [['operator' => 'lte', 'value' => '5'], 2, 1],
        [['from' => '2.5', 'to' => '5'], 2, 1],
        [['operator' => 'notBetween', 'from' => '2.5', 'to' => '5'], 1, 3],
        [['operator' => 'notBetween', 'to' => '5'], 1, 3],
    ] as [$value, $total, $firstTeam]) {
        $result = $table->getResult(Request::create('/', 'GET', ['total' => $value]));
        expect($result->pagination->total)->toBe($total)
            ->and($result->items->first()->team)->toBe($firstTeam);
    }
})->with([false, true]);
