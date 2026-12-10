<?php

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\PropertyContext;
use Merq\DataTable\Action;
use Merq\DataTable\Table;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('extends class actions by name and uses the same definitions for display and execution', function () {
    $table = new class extends Table
    {
        public function actions(): array
        {
            return [
                Action::event('open', 'Open', 'directory:open'),
                Action::event('inspect', 'Inspect', 'directory:inspect'),
            ];
        }
    };
    $table->setSource(['a' => ['name' => 'Ada']]);
    $open = Action::server('open', 'Open profile', fn ($row) => $row['name']);
    $table->withActions(collect([$open, null, Action::event('copy', 'Copy', 'directory:copy')]));
    $table->action('inspect')->confirm('Inspect this row?');
    $copy = Action::event('copy', 'Copy name', 'directory:copy-name');
    $table->addAction($copy);

    $request = Request::create('/', 'POST', ['row' => 'a', 'action' => 'open']);
    $view = $table->toInertiaProperty(new PropertyContext('users', [], $request));
    $actions = $view['rows'][0]['actions'];

    expect(array_column($actions, 'name'))->toBe(['open', 'inspect', 'copy'])
        ->and($actions[0]['type'])->toBe('server')
        ->and($actions[1]['confirmation'])->toBe('Inspect this row?')
        ->and($actions[2]['event'])->toBe('directory:copy-name')
        ->and($table->action('open'))->toBe($open)
        ->and($table->action('missing'))->toBeNull()
        ->and($table->runAction($request))->toBe('Ada');
});

it('resolves row actions from the registered table and rechecks authorization at execution', function () {
    $permitted = true;
    $table = Table::make(['a' => ['name' => 'Ada'], 'b' => ['name' => 'Bea']])->searchable(['name'])
        ->addAction(Action::event('inspect', 'Inspect', 'directory:inspect'))
        ->addAction(Action::server('open', 'Open', fn ($row) => $row['name'])->can(function () use (&$permitted) {
            return $permitted;
        }));
    $request = Request::create('/?search=Ada', 'POST', ['row' => 'a', 'action' => 'open']);
    $view = $table->toInertiaProperty(new PropertyContext('users', [], $request));
    expect($view)->not->toHaveKey('selectable')
        ->and($view['rows'][0]['actions'][0]['event'])->toBe('directory:inspect')
        ->and($table->runAction($request))->toBe('Ada');
    $permitted = false;
    expect(fn () => $table->runAction($request))->toThrow(HttpException::class);
    $request->merge(['row' => 'b']);
    expect(fn () => $table->runAction($request))->toThrow(HttpException::class);
    $request->merge(['action' => 'inspect']);
    expect(fn () => $table->runAction($request))->toThrow(HttpException::class);
});

it('applies bulk eligibility and rejects stale scopes and mixed targets', function () {
    $table = Table::make(['a' => ['active' => true], 'b' => ['active' => false], 'c' => ['active' => true]])
        ->selectable(fn ($row) => $row['active'])
        ->addAction(Action::server('archive', 'Archive', fn ($items) => $items->keys()->all())->bulk());
    $scope = $table->toInertiaProperty(new PropertyContext('users', [], Request::create('/')))['selectionScope'];
    $run = fn ($selection, $extra = []) => $table->runAction(Request::create('/', 'POST', [
        'action' => 'archive', 'selection' => $selection, ...$extra,
    ]));
    $all = ['scope' => $scope, 'mode' => 'all', 'except' => ['a']];
    expect($run($all))->toBe(['c'])
        ->and(fn () => $run([...$all, 'scope' => 'stale']))->toThrow(ValidationException::class)
        ->and(fn () => $run($all, ['row' => 'a']))->toThrow(ValidationException::class);
});

it('enforces action-specific bulk permissions independently of the selection predicate', function () {
    $allowed = true;
    $table = Table::make(['a' => ['team' => 'A'], 'b' => ['team' => 'B']])->selectable()
        ->addAction(Action::server('archive', 'Archive', fn ($items) => $items->keys()->all())
            ->bulk()->forRows(fn ($row) => $row['team'] === 'A')
            ->can(function () use (&$allowed) {
                return $allowed;
            }));
    $view = $table->toInertiaProperty(new PropertyContext('users', [], Request::create('/')));
    $request = Request::create('/', 'POST', ['action' => 'archive', 'selection' => [
        'mode' => 'all', 'scope' => $view['selectionScope'], 'except' => [],
    ]]);
    expect($table->runAction($request))->toBe(['a']);
    $allowed = false;
    expect(fn () => $table->runAction($request))->toThrow(HttpException::class);
});
