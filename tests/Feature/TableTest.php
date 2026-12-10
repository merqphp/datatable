<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Merq\DataTable\Column;
use Merq\DataTable\ColumnCollection;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Table;
use Merq\DataTable\Tests\Fixtures\Models\Customer;
use Merq\DataTable\Tests\Fixtures\Tables\CustomerTable;

beforeEach(function () {
    Schema::create('customers', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->nullable();
        $table->string('internal_note')->nullable();
    });
});

it('builds text columns and rows only when Inertia resolves the table', function () {
    Customer::query()->insert([
        'id' => 42,
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'internal_note' => 'Not included in the table',
    ]);

    DB::enableQueryLog();

    $table = Table::make(Customer::query())->paginate(false)->withColumns([
        Text::make('Name')->name('name'),
        Text::make('E-mail', 'email')->name('email'),
        Text::make('Initial', fn (Customer $customer): string => mb_substr($customer->name, 0, 1))->name('initial'),
    ]);

    $response = Inertia::render('Customers/Index', ['customers' => $table]);

    expect(DB::getQueryLog())->toBeEmpty();

    Route::get('/customers', fn () => $response);

    $this->get('/customers', ['X-Inertia' => 'true'])
        ->assertOk()
        ->assertJsonPath('props.customers', [
            'columns' => [
                ['id' => 'name', 'title' => 'Name'],
                ['id' => 'email', 'title' => 'E-mail'],
                ['id' => 'initial', 'title' => 'Initial'],
            ],
            'rows' => [
                [
                    'key' => 42,
                    'cells' => [
                        ['column' => 'name', 'component' => 'DataTable::Columns/Text', 'props' => ['value' => 'Ada Lovelace']],
                        ['column' => 'email', 'component' => 'DataTable::Columns/Text', 'props' => ['value' => 'ada@example.com']],
                        ['column' => 'initial', 'component' => 'DataTable::Columns/Text', 'props' => ['value' => 'A']],
                    ],
                ],
            ],
            'pagination' => null,
        ]);

    expect(DB::getQueryLog())->toHaveCount(1);
});

it('builds a class-defined table with additional and modified columns', function () {
    Customer::query()->insert(['id' => 7, 'name' => 'Grace Hopper']);

    $table = CustomerTable::make()
        ->paginate(false)
        ->withColumns(collect([Text::make('E-mail', 'email')->name('email')]))
        ->withColumns(fn (ColumnCollection $columns) => $columns
            ->prepend(Text::make('ID', 'id')->name('id'))
        );

    Route::get('/customers', fn () => Inertia::render('Customers/Index', ['customers' => $table]));

    $this->get('/customers', ['X-Inertia' => 'true'])
        ->assertOk()
        ->assertJsonPath('props.customers', [
            'columns' => [
                ['id' => 'id', 'title' => 'ID'],
                ['id' => 'name', 'title' => 'Name'],
                ['id' => 'email', 'title' => 'E-mail'],
            ],
            'rows' => [
                [
                    'key' => 7,
                    'cells' => [
                        ['column' => 'id', 'component' => 'DataTable::Columns/Text', 'props' => ['value' => 7]],
                        ['column' => 'name', 'component' => 'DataTable::Columns/Text', 'props' => ['value' => 'Grace Hopper']],
                        ['column' => 'email', 'component' => 'DataTable::Columns/Text', 'props' => ['value' => null]],
                    ],
                ],
            ],
            'pagination' => null,
        ]);
});

it('keeps the first name assigned to a column', function (?string $explicitName, string $expectedName) {
    $column = Text::make('Email');
    if ($explicitName !== null) {
        $column->name($explicitName);
        expect(fn () => $column->name('contact'))->toThrow(LogicException::class);
    }

    $table = Table::make([])->addColumn($column);
    expect($column->getName())->toBe($expectedName)
        ->and($column->name($expectedName))->toBe($column)
        ->and(fn () => $column->name('contact'))->toThrow(LogicException::class)
        ->and(fn () => $column->name(null))->toThrow(LogicException::class);

    $table->withColumns(fn (ColumnCollection $columns) => $columns->append($column));
    expect($table->column($expectedName))->toBe($column)
        ->and($table->column('contact'))->toBeNull()
        ->and($table->getColumns()->all())->toHaveCount(1);
})->with([
    'explicit name' => ['email', 'email'],
    'generated name' => [null, 'col-01-email'],
    'numeric name' => ['0', '0'],
]);

it('positions named columns around an existing column', function (string $method, array $expected) {
    $name = Text::make('Name')->name('name');
    $email = Text::make('Email')->name('email');
    $team = Text::make('Team')->name('team');

    $columns = ColumnCollection::of([$name, $email]);
    $columns->{$method}('email', $team);
    expect($columns->all()->keys()->all())->toBe($expected);

    $columns = ColumnCollection::of([$team, $name, $email]);
    $columns->{$method}('email', $team);
    expect($columns->all()->keys()->all())->toBe($expected);

    $replacement = Text::make('Work email')->name('email');
    $columns->{$method}('email', $replacement);
    expect($columns->all()->keys()->all())->toBe($expected)
        ->and($columns->all()->get('email'))->toBe($replacement);

    $columns->{$method}('missing', $name);
    expect($columns->all()->last())->toBe($name)
        ->and($columns->all())->toHaveCount(3);
})->with([
    ['before', ['name', 'team', 'email']],
    ['after', ['name', 'email', 'team']],
]);

it('only builds a permission-gated column when access is granted', function (bool $allowed) {
    Gate::define('view-primary-contact', fn (?object $user) => $allowed);
    DB::enableQueryLog();

    $table = new class extends Table
    {
        public function columns(): array
        {
            return [
                Text::make('Name')->name('name'),
                Gate::allows('view-primary-contact')
                    ? Text::make('Primary contact')->name('contact')->link('/customers/'.Customer::query()->min('id'))
                    : null,
            ];
        }
    };

    expect($table->column('contact') !== null)->toBe($allowed)
        ->and(DB::getQueryLog())->toHaveCount($allowed ? 1 : 0);
})->with([false, true]);

it('skips null columns without changing their order or generated names', function () {
    $table = Table::make([])
        ->addColumn(null)
        ->withColumns(null)
        ->withColumns(collect([Text::make('First'), null, Text::make('Second')]))
        ->withColumns(function (ColumnCollection $columns) {
            $columns->add(null)
                ->prepend(null)
                ->append(null)
                ->before('col-01-first', null)
                ->after('col-02-second', null);
        })
        ->addColumn(Text::make('Third'));

    expect($table->getColumns()->all()->keys()->all())
        ->toBe(['col-01-first', 'col-02-second', 'col-03-third']);
});

it('keeps the column definitions when the source is empty', function () {
    Route::get('/customers', fn () => Inertia::render('Customers/Index', [
        'customers' => Table::make(Customer::query())->paginate(false)->withColumns([Text::make('Name')]),
    ]));

    $this->get('/customers', ['X-Inertia' => 'true'])
        ->assertOk()
        ->assertJsonPath('props.customers', [
            'columns' => [
                ['id' => 'col-01-name', 'title' => 'Name'],
            ],
            'rows' => [],
            'pagination' => null,
            'emptyState' => 'table',
        ]);
});

it('does not query the source when a partial reload excludes the table', function () {
    Route::get('/customers', fn () => Inertia::render('Customers/Index', [
        'customers' => CustomerTable::make(),
        'status' => 'ready',
    ]));

    DB::enableQueryLog();

    $this->get('/customers', [
        'X-Inertia' => 'true',
        'X-Inertia-Partial-Component' => 'Customers/Index',
        'X-Inertia-Partial-Data' => 'status',
    ])
        ->assertOk()
        ->assertJsonPath('props.status', 'ready')
        ->assertJsonMissingPath('props.customers');

    expect(DB::getQueryLog())->toBeEmpty();
});

it('builds custom component props from the resolved value and resource', function () {
    Customer::query()->insert(['id' => 42, 'name' => 'Ada Lovelace']);

    $column = new class('Profile', 'name') extends Column
    {
        public function component(): string
        {
            return 'App::Columns/Profile';
        }

        public function toView(mixed $value, mixed $resource): array
        {
            return ['label' => $value, 'href' => '/customers/'.$resource->getKey()];
        }
    };

    Route::get('/customers', fn () => Inertia::render('Customers/Index', [
        'customers' => Table::make(Customer::query())->withColumns([$column->name('profile')]),
    ]));

    $this->get('/customers', ['X-Inertia' => 'true'])
        ->assertOk()
        ->assertJsonPath('props.customers.rows.0.cells.0', [
            'column' => 'profile',
            'component' => 'App::Columns/Profile',
            'props' => ['label' => 'Ada Lovelace', 'href' => '/customers/42'],
        ]);
});

it('serializes empty component props as an object', function () {
    Customer::query()->insert(['id' => 42, 'name' => 'Ada Lovelace']);

    $column = new class('Actions') extends Column
    {
        public function component(): string
        {
            return 'App::Columns/Actions';
        }

        public function toView(mixed $value, mixed $resource): array
        {
            return [];
        }
    };

    Route::get('/customers', fn () => Inertia::render('Customers/Index', [
        'customers' => Table::make(Customer::query())->withColumns([$column]),
    ]));

    $response = $this->get('/customers', ['X-Inertia' => 'true'])->assertOk();
    $cell = json_decode($response->getContent())->props->customers->rows[0]->cells[0];

    expect($cell->props)->toBeInstanceOf(stdClass::class)
        ->and((array) $cell->props)->toBeEmpty();
});
