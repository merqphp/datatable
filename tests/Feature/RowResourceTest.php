<?php

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\PropertyContext;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Table;

it('maps only returned rows, keeps cell inputs intact and configures selection independently', function () {
    $rows = [
        ['id' => 'u-1', 'email' => 'a@example.com', 'active' => true, 'private' => 'hidden'],
        ['id' => 'u-2', 'email' => 'b@example.com', 'active' => false, 'private' => 'hidden'],
    ];
    $table = Table::make($rows)->keyBy('id')->column(Text::make('Email'))->perPageOptions([1]);
    $render = fn ($page = 1) => $table->toInertiaProperty(new PropertyContext('users', [], Request::create("/?page={$page}")));

    expect($render())->not->toHaveKey('selectable')
        ->and($render()['rows'][0])->not->toHaveKeys(['resource', 'selectable']);

    $calls = [];
    $table->selectable(fn ($row) => $row['active'])->mapResource(function ($row) use (&$calls) {
        $calls[] = $row['id'];

        return ['id' => $row['id']];
    });
    $view = $render(2);
    expect($calls)->toBe(['u-2'])
        ->and($view['selectable'])->toBeTrue()
        ->and($view['rows'][0]['selectable'])->toBeFalse()
        ->and($view['rows'][0]['resource'])->toBe(['id' => 'u-2'])
        ->and($view['rows'][0]['key'])->toBe('u-2')
        ->and($view['rows'][0]['cells'][0]['props']->value)->toBe('b@example.com');

    $table->mapResource(null)->selectable()->keyBy(fn ($row) => $row['email']);
    expect($render()['rows'][0])->not->toHaveKey('resource')
        ->and($render()['rows'][0]['key'])->toBe('a@example.com')
        ->and($render()['selectable'])->toBeTrue();

    $table->mapResource(fn () => null)->selectable(false);
    expect($render()['rows'][0])->toHaveKey('resource', null)
        ->and($render())->not->toHaveKey('selectable');
});

it('rejects missing and ambiguous row identifiers', function () {
    $table = Table::make([['id' => '7'], ['id' => 7]])->selectable();
    $render = fn () => $table->toInertiaProperty(new PropertyContext('users', [], Request::create('/')));

    $table->keyBy('id');
    expect($render)->toThrow(LogicException::class, 'Duplicate table row key');
    $table->keyBy('missing');
    expect($render)->toThrow(LogicException::class, 'A table row key must be a string or integer.');
});

it('resolves Laravel JSON resources with the table request', function () {
    $table = Table::make([['id' => 17]])->mapResource(fn ($row) => new class($row) extends JsonResource
    {
        public function toArray(Request $request): array
        {
            return ['id' => $this->resource['id'], 'locale' => $request->query('locale')];
        }
    });

    $view = $table->toInertiaProperty(new PropertyContext('users', [], Request::create('/?locale=sk')));

    expect($view['rows'][0]['resource'])->toBe(['id' => 17, 'locale' => 'sk']);
});
