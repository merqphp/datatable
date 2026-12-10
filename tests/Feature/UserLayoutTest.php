<?php

use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\PropertyContext;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Contracts\LayoutStore;
use Merq\DataTable\Table;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('isolates layouts by user and table and reconciles columns against the current definition', function () {
    app()->instance(LayoutStore::class, new class implements LayoutStore
    {
        /**
         * @var array<string, array<string, array>>
         */
        private array $layouts = [];

        public function load(Authenticatable $user, string $key): array
        {
            return $this->layouts[$user->getAuthIdentifier()][$key] ?? [];
        }

        public function save(Authenticatable $user, string $key, array $layout): void
        {
            $this->layouts[$user->getAuthIdentifier()][$key] = $layout;
        }

        public function forget(Authenticatable $user, string $key): void
        {
            unset($this->layouts[$user->getAuthIdentifier()][$key]);
        }
    });
    $directory = fn (string $key) => Table::make([])->rememberLayout($key, store: LayoutStore::class)->withColumns([
        Text::make('Name')->name('name'), Text::make('Team')->name('team'), Text::make('Email')->name('email'),
    ]);
    $table = $directory('staff');
    $request = function (?int $user, array $data = []) {
        $request = Request::create('/', 'PUT', $data);
        $request->setUserResolver(fn () => $user === null ? null : new GenericUser(['id' => $user]));

        return $request;
    };
    $view = fn ($table, $user) => $table->toInertiaProperty(new PropertyContext('staff', [], $request($user)));
    $team = ['id' => 'team', 'visible' => false, 'width' => 80];
    $name = ['id' => 'name', 'visible' => true, 'width' => 240];
    $email = ['id' => 'email', 'visible' => true, 'width' => null];

    $table->saveLayout($request(1, ['layout' => [$team, $name, $email]]));
    expect($view($table, 1)['layout']['entries'])->toBe([$team, $name, $email])
        ->and($view($table, 2)['layout']['entries'])->toBe([])
        ->and($view($directory('customers'), 1)['layout']['entries'])->toBe([])
        ->and($view($table, null)['layout']['mode'])->toBe('client');

    $table->exceptColumns('team')->addColumn(Text::make('Projects')->name('projects'));
    $table->saveLayout($request(1, ['layout' => [$email, $name]]));
    expect($view($table, 1)['layout']['entries'])->toBe([$email, $name])
        ->and($view($directory('staff'), 1)['layout']['entries'])->toBe([$team, $email, $name])
        ->and(array_column($view($table, 1)['columns'], 'id'))->toContain('projects')
        ->and(fn () => $table->saveLayout($request(1, ['layout' => [$team]])))->toThrow(ValidationException::class)
        ->and(fn () => $table->saveLayout($request(1, ['layout' => [$name, $name]])))->toThrow(ValidationException::class)
        ->and(fn () => $table->saveLayout($request(1, ['layout' => [[...$name, 'width' => -5]]])))->toThrow(ValidationException::class)
        ->and(fn () => $table->saveLayout($request(null, ['layout' => []])))->toThrow(HttpException::class);

    $table->saveLayout($request(1, ['resetWidths' => true]));
    expect($view($directory('staff'), 1)['layout']['entries'])->toBe([
        [...$team, 'width' => null], $email, [...$name, 'width' => null],
    ]);

    $table->saveLayout($request(1, ['layout' => []]));
    expect($view($directory('staff'), 1)['layout']['entries'])->toBe([]);
});

it('keeps guest and account layouts separate for each table in the browser', function () {
    $request = Request::create('/');
    $view = fn ($key) => Table::make([])->rememberLayout($key)->toInertiaProperty(new PropertyContext('table', [], $request))['layout'];
    $guest = $view('staff');
    expect($guest['mode'])->toBe('client')->and($view('staff'))->toBe($guest)
        ->and($view('projects')['scope'])->not->toBe($guest['scope']);
    $request->setUserResolver(fn () => new GenericUser(['id' => 1]));
    $staff = $view('staff');
    expect($staff['mode'])->toBe('client')->and($staff)->not->toHaveKey('entries')
        ->and($staff['scope'])->not->toBe($guest['scope'])
        ->and($view('staff'))->toBe($staff)->and($view('projects')['scope'])->not->toBe($staff['scope']);
    $request->setUserResolver(fn () => new GenericUser(['id' => 2]));
    expect($view('staff')['scope'])->not->toBe($staff['scope'])
        ->and(fn () => Table::make([])->rememberLayout('staff')->saveLayout($request))->toThrow(HttpException::class);
});

it('defines fixed, default and growing column widths independently of saved preferences', function () {
    expect(Text::make('ID')->fixedWidth(72)->renderHeader('id')['sizing'])->toBe(['fixed' => 72])
        ->and(Text::make('Name')->defaultWidth(180)->minWidth(120)->maxWidth(320)->renderHeader('name')['sizing'])
        ->toBe(['default' => 180, 'min' => 120, 'max' => 320])
        ->and(Text::make('Email')->grow()->minWidth(220)->renderHeader('email')['sizing'])->toBe(['grow' => true, 'min' => 220])
        ->and(fn () => Text::make('Name')->minWidth(400)->maxWidth(100)->renderHeader('name'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Text::make('Name')->defaultWidth(0))->toThrow(InvalidArgumentException::class);
});
