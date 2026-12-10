<?php

use Illuminate\Http\Request;
use Inertia\PropertyContext;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\FilterState;
use Merq\DataTable\Filters\Boolean;
use Merq\DataTable\Filters\Select;
use Merq\DataTable\Table;

it('resolves dependencies regardless of definition order and ignores hidden selections and sorts', function () {
    $evaluations = 0;
    $table = Table::make([
        ['name' => 'Ben', 'active' => true, 'team' => 'sales'],
        ['name' => 'Ana', 'active' => false, 'team' => 'ops'],
    ])->withQueryPrefix('t_')->withFilters([
        Select::make('Team', 'team')->options(['ops' => 'Operations'])
            ->displayWhen(function (FilterState $filters) use (&$evaluations) {
                $evaluations++;

                return $filters->value('active') === '0';
            }),
        Boolean::make('Active', 'active'),
    ])->withColumns([
        Text::make('Name')->name('name'),
        Text::make('Team')->name('team')->sortable()->summarize(fn () => 'Teams')
            ->displayWhen(fn (FilterState $filters) => $filters->isApplied('team')),
        Text::make('Status')->name('status')->displayUnless(fn (FilterState $filters) => $filters->isApplied('active')),
    ])->defaultSort('team');

    $render = fn ($query) => $table->toInertiaProperty(new PropertyContext('users', [], Request::create('/', 'GET', [
        't_team' => 'ops', 't_sort_by' => 'team', 't_sort_direction' => 'asc', ...$query,
    ])));
    $hidden = $render(['active' => '0']);
    expect($evaluations)->toBe(1)
        ->and(array_column($hidden['filters'], 'name'))->toBe(['active'])
        ->and($hidden['hiddenFilterFields'])->toBe(['t_team'])
        ->and(array_column($hidden['columns'], 'id'))->toBe(['name', 'status'])
        ->and(array_column($hidden['rows'], 'key'))->toBe([0, 1])
        ->and(array_column($hidden['rows'][0]['cells'], 'column'))->toBe(['name', 'status']);

    $shown = $render(['t_active' => '0']);
    expect($evaluations)->toBe(2)
        ->and(array_column($shown['filters'], 'name'))->toBe(['team', 'active'])
        ->and($shown)->not->toHaveKey('hiddenFilterFields')
        ->and(array_column($shown['columns'], 'id'))->toBe(['name', 'team'])
        ->and($shown['columns'][1]['summary']['props']->value)->toBe('Teams')
        ->and($shown['columns'][1]['sorting']['direction'])->toBe('asc')
        ->and(array_column($shown['rows'], 'key'))->toBe([1])
        ->and(array_column($shown['rows'][0]['cells'], 'column'))->toBe(['name', 'team']);

    $invalid = $render(['t_active' => 'bad']);
    expect(array_column($invalid['filters'], 'name'))->toBe(['active'])
        ->and($invalid['rows'])->toHaveCount(2);
});

it('evaluates column and filter visibility with the request resolving the table', function () {
    $table = Table::make([['active' => true]])->withFilters([
        Boolean::make('Active', 'active'),
        Boolean::make('Paid', 'paid')->displayUnless(
            fn (FilterState $filters, Request $request) => $request->is('public') || ! $filters->isApplied('active')
        ),
    ])->addColumn(Text::make('Paid')->name('paid')->displayWhen(
        fn (FilterState $filters, Request $request) => $request->is('staff') && $filters->isApplied('active')
    ));

    $render = fn ($url) => $table->toInertiaProperty(new PropertyContext('users', [], Request::create($url)));
    $staff = $render('/staff?active=1');
    $public = $render('/public?active=1');

    expect(array_column($staff['filters'], 'name'))->toBe(['active', 'paid'])
        ->and(array_column($staff['columns'], 'id'))->toBe(['paid'])
        ->and(array_column($public['filters'], 'name'))->toBe(['active'])
        ->and($public['columns'])->toBe([]);
});

it('customizes class-defined filters and columns on an existing table', function () {
    $table = new class extends Table
    {
        public function filters(): array
        {
            return [Boolean::make('Active', 'active'), Boolean::make('Paid', 'paid')];
        }

        public function columns(): array
        {
            return [Text::make('Name')->name('name'), Text::make('Paid')->name('paid')->sortable()];
        }
    };
    $table->setSource([['name' => 'Ana', 'active' => true, 'paid' => false]])->searchable(['name'])
        ->onlyFilters('paid')->onlyFilters(['active', 'extra'])->exceptFilters('paid')
        ->onlyColumns(['paid', 'name'])->exceptColumns('paid')->defaultSort('paid');
    $table->filter('active')->displayUnless(true);
    $table->column('name')->title('Customer');
    $table->addFilter(Boolean::make('Extra', 'extra')->displayUnless(fn (FilterState $filters) => $filters->isApplied('paid')));
    $render = fn () => $table->toInertiaProperty(new PropertyContext('users', [], Request::create('/?paid=1&active=0&search=Ana')));

    $view = $render();
    expect(array_column($view['filters'], 'name'))->toBe(['extra'])
        ->and(array_column($view['columns'], 'title'))->toBe(['Customer'])
        ->and($view['rows'])->toHaveCount(1);

    $table->filter('active')->displayWhen(null);
    $table->withoutFilter()->withoutColumns();
    $view = $render();
    expect($view)->not->toHaveKey('filters')
        ->and($view['search']['value'])->toBe('Ana')
        ->and($view['columns'])->toBe([])
        ->and($view['rows'][0]['cells'])->toBe([]);

    $table->withoutFilter(false)->withoutColumns(false);
    $view = $render();
    expect(array_column($view['filters'], 'name'))->toBe(['active', 'extra'])
        ->and(array_column($view['columns'], 'id'))->toBe(['name'])
        ->and($view['rows'])->toBe([])
        ->and($view['emptyState'])->toBe('results');
});

it('reports circular filter dependencies by name', function () {
    $table = Table::make([])->withFilters([
        Boolean::make('First', 'first')->displayWhen(fn (FilterState $filters) => $filters->isApplied('second')),
        Boolean::make('Second', 'second')->displayUnless(fn (FilterState $filters) => $filters->isApplied('first')),
    ]);

    expect(fn () => $table->getResult())->toThrow(LogicException::class, 'first -> second -> first');
});
