<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\PropertyContext;
use Laravel\Scout\Builder;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\Engine;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Filters\Boolean;
use Merq\DataTable\Filters\DateRange;
use Merq\DataTable\Filters\NumberRange;
use Merq\DataTable\Filters\Select;
use Merq\DataTable\Sources\ScoutSource;
use Merq\DataTable\Table;
use Merq\DataTable\Tests\Fixtures\Models\SearchableCustomer;

beforeEach(function () {
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->integer('tenant');
        $table->integer('amount');
        $table->boolean('active');
        $table->string('team');
        $table->dateTime('joined');
    });

    foreach ([
        [1, 'Match One', 1, 7, true, 'A'], [2, 'Match Two', 1, 15, true, 'B'],
        [3, 'Match Three', 1, 22, true, 'A'], [4, 'Match Four', 1, 30, false, 'A'],
        [5, 'Match Five', 2, 10, true, 'A'], [6, 'Other', 1, 10, true, 'B'],
    ] as [$id, $name, $tenant, $amount, $active, $team]) {
        SearchableCustomer::query()->insert(compact('id', 'name', 'tenant', 'amount', 'active', 'team') + ['joined' => "2026-01-0{$id} 14:30:00"]);
    }
});

it('preserves the Scout query and ranks, and paginates, sorts and summarizes filtered matches', function (string $engine) {
    config(['scout.driver' => $engine]);
    $builder = SearchableCustomer::search('Other')->where('tenant', 1)->orderBy('id');
    $table = Table::make($builder)->searchable()->withQueryPrefix('t_')->perPageOptions([1, 2])
        ->addColumn(Text::make('Amount')->name('amount')->sortable()
            ->summarize(fn ($matches) => $matches->sum('amount'), all: true))
        ->withFilters([
            Select::make('Team', 'team')->multiple()->options(['A' => 'A', 'B' => 'B']),
            Boolean::make('Active', 'active'),
            NumberRange::make('Amount', 'amount'),
        ]);
    $query = [
        't_search' => 'Match', 't_team' => ['A', 'B'], 't_active' => '1',
        't_amount' => ['from' => '8', 'to' => '25'], 't_sort_by' => 'amount', 't_sort_direction' => 'desc',
    ];
    $render = fn ($params) => $table->toInertiaProperty(new PropertyContext('users', [], Request::create('/', 'GET', $params)));
    $first = $render($query);
    expect($table->getSource())->toBeInstanceOf(ScoutSource::class)
        ->and($first['rows'][0]['key'])->toBe(3)
        ->and($first['pagination']['total'])->toBe(2)
        ->and($first['pagination']['pageName'])->toBe('t_page')
        ->and($first['columns'][0]['summary']['props']->value)->toBe(37)
        ->and($render($query + ['t_page' => 999])['rows'][0]['key'])->toBe(2)
        ->and($render(['t_search' => 'Missing'])['emptyState'])->toBe('results')
        ->and($render([])['rows'][0]['key'])->toBe(6)
        ->and($builder->query)->toBe('Other')
        ->and($builder->orders)->toBe([['column' => 'id', 'direction' => 'asc']]);

    $table->paginate(false);
    expect($render($query)['rows'])->toHaveCount(2)
        ->and($render($query)['pagination'])->toBeNull();
})->with(['database', 'collection']);

it('composes the original database query callback with full-day and outside-range constraints', function () {
    config(['scout.driver' => 'database']);
    $table = Table::make(SearchableCustomer::search('Match')->where('tenant', 1)
        ->query(fn ($sql) => $sql->where('active', true))->orderBy('id'))
        ->withFilters([DateRange::make('Joined', 'joined'), NumberRange::make('Amount', 'amount')]);
    $request = Request::create('/', 'GET', [
        'joined' => ['to' => '2026-01-03'],
        'amount' => ['operator' => 'notBetween', 'from' => '10', 'to' => '20'],
    ]);

    expect($table->getResult($request)->items->modelKeys())->toBe([1, 3]);
});

it('supports class-defined Scout builders, custom callbacks and limited result windows', function () {
    config(['scout.driver' => 'database']);
    $table = new class extends Table
    {
        public function source(): Builder
        {
            return SearchableCustomer::search()->where('tenant', 1)->orderBy('id')->take(3);
        }
    };
    $table->searchable(function (Builder $builder, string $term) {
        $builder->query = strtoupper($term);
    })->addFilter(Select::make('Team', 'team')->options(['A' => 'A'])
        ->using(fn (Builder $builder, $team) => $builder->where('team', $team)))->perPageOptions([2]);

    $result = $table->getResult(Request::create('/?page=2'));
    expect($result->pagination->total)->toBe(3)
        ->and($result->items->modelKeys())->toBe([3])
        ->and($table->paginate(false)->getResult(Request::create('/?search=Match&team=A'))->items->modelKeys())->toBe([1, 3, 4])
        ->and(fn () => $table->cursorPaginate()->getResult())->toThrow(LogicException::class, 'CursorPaginatable');
});

it('reads every engine page for whole-result summaries instead of aggregating a capped search response', function () {
    $engine = Mockery::mock(Engine::class);
    $engine->shouldReceive('paginate')->twice()
        ->andReturnUsing(fn ($builder, $size, $page) => range(($page - 1) * $size + 1, min($page * $size, 103)));
    $engine->shouldReceive('getTotalCount')->twice()->andReturn(103);
    $engine->shouldReceive('map')->twice()->andReturnUsing(
        fn ($builder, $ids, $model) => $model->newCollection(array_map(fn ($id) => $model->newFromBuilder(['id' => $id]), $ids)),
    );
    app(EngineManager::class)->extend('paged-test', fn () => $engine);
    config(['scout.driver' => 'paged-test']);

    $source = new ScoutSource(SearchableCustomer::search('term'));
    expect($source->summarize(fn ($matches) => $matches->modelKeys()))->toBe(range(1, 103));
});

it('resolves cross-page selections within the search, filters, source scope and eligibility', function (string $adapter) {
    config(['scout.driver' => 'database']);
    $query = SearchableCustomer::query()->where('tenant', 1)->orderBy('id');
    $source = match ($adapter) {
        'scout' => SearchableCustomer::search()->where('tenant', 1)->orderBy('id'),
        'eloquent' => $query,
        'collection' => $query->get(),
    };
    $table = Table::make($source)->selectionScope('tenant-1')->selectable(fn ($row) => $row->active)
        ->keyBy(fn ($row) => 'c-'.$row->id)->searchable(['name'])->withQueryPrefix('t_')
        ->addFilter(Select::make('Team', 'team')->options(['A' => 'A', 'B' => 'B']))->perPageOptions([1]);
    $request = Request::create('/?t_team=A&t_search=Match&t_page=2');
    $view = $table->toInertiaProperty(new PropertyContext('users', [], $request));
    $all = ['scope' => $view['selectionScope'], 'mode' => 'all', 'except' => []];
    $resolve = fn ($selection) => $table->selectedItems($selection, $request)->keys()->all();

    expect($view['rows'])->toHaveCount(1)
        ->and($resolve($all))->toBe(['c-1', 'c-3'])
        ->and($resolve([...$all, 'except' => ['c-1']]))->toBe(['c-3'])
        ->and($resolve(['scope' => $all['scope'], 'mode' => 'explicit', 'keys' => ['c-1', 'c-2', 'c-4', 'c-5', 'c-6']]))->toBe(['c-1'])
        ->and(fn () => $table->selectedItems($all, Request::create('/?t_team=B')))->toThrow(ValidationException::class)
        ->and(fn () => $resolve([...$all, 'keys' => []]))->toThrow(ValidationException::class)
        ->and(fn () => $resolve([...$all, 'except' => [null]]))->toThrow(ValidationException::class)
        ->and(fn () => $table->selectable(false)->selectedItems($all, $request))->toThrow(ValidationException::class);
})->with(['eloquent', 'scout', 'collection']);

it('uses an empty filter constraint for pages, totals and selected records', function (string $adapter) {
    config(['scout.driver' => 'database']);
    $source = match ($adapter) {
        'scout' => SearchableCustomer::search(),
        'eloquent' => SearchableCustomer::query(),
        'collection' => SearchableCustomer::all(),
    };
    $filter = Boolean::make('Active', 'active')->fallback(fn ($rows) => $rows->where('team', 'B'));
    $table = Table::make($source)->addFilter($filter)->selectable()->perPageOptions([1])
        ->addColumn(Text::make('Amount')->summarize(fn ($source) => $source->sum('amount'), all: true))
        ->defaultSort(fn ($rows) => $rows instanceof Collection ? $rows->sortByDesc('id') : $rows->orderBy('id', 'desc'));
    $render = fn ($query = '') => $table->toInertiaProperty(new PropertyContext('table', [], Request::create('/'.$query)));

    $view = $render();
    $selection = ['mode' => 'all', 'except' => [], 'scope' => $view['selectionScope']];
    expect($view['rows'][0]['key'])->toBe(6)
        ->and($view['filters'][0]['value'])->toBeNull()
        ->and($view['pagination']['total'])->toBe(2)
        ->and((int) $view['columns'][0]['summary']['props']->value)->toBe(25)
        ->and($table->selectedItems($selection)->keys()->all())->toBe([6, 2])
        ->and($render('?active=0')['rows'][0]['key'])->toBe(4)
        ->and($render('?active=bogus')['pagination']['total'])->toBe(2);

    $filter->displayWhen(false);
    expect($render()['pagination']['total'])->toBe(6)
        ->and(fn () => $table->selectedItems($selection))->toThrow(ValidationException::class);

    $filter->displayWhen(true)->fallback(fn ($source) => $source->where('team', 'missing'));
    expect($render()['emptyState'])->toBe('results');
    $table->withoutFilter();
    expect($render()['pagination']['total'])->toBe(6);
})->with(['eloquent', 'scout', 'collection']);

it('loads only explicit Eloquent primary keys in table order and checks eligibility', function (bool $useKeyBy) {
    $query = SearchableCustomer::query()->where('tenant', 1)->orderByDesc('id');
    $table = Table::make($query)->selectable(fn ($row) => $row->active)->searchable(['name']);
    if ($useKeyBy) {
        $table->keyBy('id');
    }

    $request = Request::create('/?search=Match');
    $scope = $table->toInertiaProperty(new PropertyContext('users', [], $request))['selectionScope'];
    $loaded = [];
    SearchableCustomer::retrieved(function ($row) use (&$loaded) {
        $loaded[] = $row->getKey();
    });

    $selection = ['mode' => 'explicit', 'keys' => ['1', 3, 4, 5, 6], 'scope' => $scope];
    expect($table->selectedItems($selection, $request)->keys()->all())->toBe([3, 1])
        ->and($loaded)->toBe([4, 3, 1]);
})->with([false, true]);

it('respects the original window when selecting explicit Eloquent keys', function () {
    $query = SearchableCustomer::query()->orderByDesc('id')->skip(1)->take(2);
    $table = Table::make($query)->selectable()->paginate(false);
    $scope = $table->toInertiaProperty(new PropertyContext('users', [], Request::create('/')))['selectionScope'];

    expect($table->selectedItems(['mode' => 'explicit', 'keys' => [3, 5, 6], 'scope' => $scope])
        ->keys()->all())->toBe([5]);
});

it('resolves a string primary key in the order of the filtered query', function () {
    $model = new class extends SearchableCustomer
    {
        public function getKeyName(): string
        {
            return 'name';
        }

        public function getKeyType(): string
        {
            return 'string';
        }
    };
    $query = $model->newQuery()->where('tenant', 1)->orderByDesc('id');
    $table = Table::make($query)->keyBy('name')->selectable()->paginate(false);
    $scope = $table->toInertiaProperty(new PropertyContext('users', [], Request::create('/')))['selectionScope'];
    $keys = ['Match One', 'Other', 'Match Five', 'unknown'];

    expect($table->selectedItems(['mode' => 'explicit', 'keys' => $keys, 'scope' => $scope])
        ->keys()->all())->toBe(['Other', 'Match One']);
});
