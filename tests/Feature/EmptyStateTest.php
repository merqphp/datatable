<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\PropertyContext;
use Merq\DataTable\Filters\Boolean;
use Merq\DataTable\Table;
use Merq\DataTable\Tests\Fixtures\Models\Customer;

it('distinguishes an empty source from a search or filter with no matches', function (string $adapter, bool $paginate) {
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->boolean('active');
    });
    Customer::query()->insert(['name' => 'Ada', 'active' => true]);

    $state = function (array $query, bool $empty = false) use ($adapter, $paginate) {
        $builder = Customer::query()->where('active', ! $empty);
        $source = match ($adapter) {
            'eloquent' => $builder,
            'collection' => $builder->get(),
            'array' => $builder->get()->toArray(),
        };
        $table = Table::make($source)->paginate($paginate)->withQueryPrefix('t_')
            ->searchable(['name'])->addFilter(Boolean::make('Active', 'active'));

        return $table->toInertiaProperty(new PropertyContext('table', [], Request::create('/', 'GET', $query)))['emptyState'] ?? null;
    };

    expect($state(['t_search' => 'Ada', 't_page' => 999]))->toBeNull()
        ->and($state(['t_search' => 'Grace']))->toBe('results')
        ->and($state(['t_active' => '0']))->toBe('results')
        ->and($state(['search' => 'Grace', 't_active' => 'invalid']))->toBeNull()
        ->and($state([], true))->toBe('table')
        ->and($state(['t_search' => 'Grace', 't_active' => '0'], true))->toBe('table');
})->with(['eloquent', 'collection', 'array'])->with([true, false]);

it('checks the original query only for an empty constrained result', function () {
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });
    $table = Table::make(Customer::query())->paginate(false)->searchable(['name']);
    $render = fn (string $url) => $table->toInertiaProperty(new PropertyContext('table', [], Request::create($url)));
    DB::enableQueryLog();
    $render('/');
    expect(DB::getQueryLog())->toHaveCount(1);

    Customer::query()->insert(['name' => 'Ada']);
    DB::flushQueryLog();
    $render('/?search=Ada');
    expect(DB::getQueryLog())->toHaveCount(1);

    DB::flushQueryLog();
    $render('/?search=Grace');
    expect(DB::getQueryLog())->toHaveCount(2)
        ->and(strtolower(DB::getQueryLog()[1]['query']))->toContain('exists');
});
