<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\PropertyContext;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Table;
use Merq\DataTable\Tests\Fixtures\Models\Customer;

it('summarizes the visible page and all matching rows independently', function (string $adapter) {
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->string('name');
    });
    $rows = [
        ['id' => 1, 'name' => 'Team A'],
        ['id' => 2, 'name' => 'Team B'],
        ['id' => 5, 'name' => 'Team C'],
        ['id' => 4, 'name' => 'Other'],
    ];
    Customer::query()->insert($rows);
    $source = match ($adapter) {
        'eloquent', 'cursor' => Customer::query()->orderBy('id'),
        'collection' => collect($rows),
        'array' => $rows,
    };
    $table = Table::make($source)->cursorPaginate($adapter === 'cursor')->perPageOptions([2])
        ->searchable(['name'])->withColumns([
            Text::make('ID')->summarize(fn ($page) => $page->sum('id')),
            Text::make('Name'),
            Text::make('Total')->summarize(fn ($source) => $source->sum('id'), all: true),
        ]);
    $render = fn ($url) => $table->toInertiaProperty(new PropertyContext('customers', [], Request::create($url)));
    DB::enableQueryLog();
    $first = $render('/?search=Team');
    expect($first['columns'][0]['summary']['props']->value)->toBe(3)
        ->and($first['columns'][1])->not->toHaveKey('summary')
        ->and($first['columns'][2]['summary']['props']->value)->toBe(8);
    if ($adapter === 'eloquent' || $adapter === 'cursor') {
        expect(collect(DB::getQueryLog())->filter(fn ($query) => str_contains(strtolower($query['query']), 'sum(')))->toHaveCount(1);
    }
    $second = $render($first['pagination']['nextPageUrl']);
    expect($second['columns'][0]['summary']['props']->value)->toBe(5)
        ->and($second['columns'][2]['summary']['props']->value)->toBe(8)
        ->and($render('/?search=Other')['columns'][2]['summary']['props']->value)->toBe(4)
        ->and($render('/?search=Missing')['columns'][2])->not->toHaveKey('summary');
})->with(['eloquent', 'collection', 'array', 'cursor']);

it('renders a summary through the custom column without running its row accessor', function () {
    $column = new class('Profile', fn ($row) => $row['name']) extends Text
    {
        public function component(): string
        {
            return 'Profile';
        }

        public function toView(mixed $value, mixed $resource): array
        {
            return ['label' => $value, 'isSummary' => $resource === null];
        }
    };
    $table = Table::make([['name' => 'Ada']])->addColumn($column->summarize(fn () => 0));
    $context = new PropertyContext('profiles', [], Request::create('/'));
    $result = $table->toInertiaProperty($context);
    expect($result['columns'][0]['summary']['component'])->toBe('Profile')
        ->and((array) $result['columns'][0]['summary']['props'])->toBe(['label' => 0, 'isSummary' => true])
        ->and((array) $result['rows'][0]['cells'][0]['props'])->toBe(['label' => 'Ada', 'isSummary' => false]);

    $column->summarize(null);
    expect($table->toInertiaProperty($context)['columns'][0])->not->toHaveKey('summary');
});

it('customizes the renderer and props on one column instance', function () {
    $table = Table::make([['team' => 'Design', 'status' => 'active']])->withColumns([
        Text::make('Team')->withProps(['placeholder' => 'Unassigned']),
        Text::make('Status')->name('status')->summarize(fn () => 'Total'),
    ]);
    $status = $table->column('status');
    $status->renderUsing('DataTable::Columns/Badges/Status');
    $context = new PropertyContext('users', [], Request::create('/'));
    $view = $table->toInertiaProperty($context);
    [$team, $badge] = $view['rows'][0]['cells'];

    expect($team['component'])->toBe('DataTable::Columns/Text')
        ->and((array) $team['props'])->toBe(['value' => 'Design', 'placeholder' => 'Unassigned'])
        ->and($badge['component'])->toBe('DataTable::Columns/Badges/Status')
        ->and((array) $badge['props'])->toBe(['value' => 'active']);

    $status->withProps(['size' => 'large'])->withProps(['size' => 'small', 'value' => null]);
    $view = $table->toInertiaProperty($context);
    foreach ([$view['rows'][0]['cells'][1], $view['columns'][1]['summary']] as $cell) {
        expect($cell['component'])->toBe('DataTable::Columns/Badges/Status')
            ->and((array) $cell['props'])->toBe(['value' => null, 'size' => 'small']);
    }

    $status->renderUsing(null);
    expect($table->toInertiaProperty($context)['rows'][0]['cells'][1]['component'])
        ->toBe('DataTable::Columns/Text');
});
