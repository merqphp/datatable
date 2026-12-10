<?php

use App\Http\Controllers\UsersController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Filters\Select;
use Merq\DataTable\Table;

Route::redirect('/', '/react/users/eloquent');

Route::get('/{frontend}/users/{source?}', UsersController::class)
    ->whereIn('frontend', ['react', 'vue', 'vue-reka'])
    ->whereIn('source', ['eloquent', 'scout', 'collection', 'array'])
    ->name('users.index');

Route::get('/{frontend}/composition', fn (string $frontend) => Inertia::render($frontend === 'vue-reka' ? 'Reka/Composition' : 'Composition', [
    'table' => Table::make(['ada' => ['name' => 'Ada Lovelace', 'status' => 'active']])
        ->selectable()
        ->addColumn(Text::make('Name'))
        ->searchable(['name'])
        ->addFilter(Select::make('Status', 'status')->options(['active' => 'Active']))
        ->paginate(false),
]))
    ->whereIn('frontend', ['react', 'vue', 'vue-reka'])
    ->name('composition');

Route::get('/{frontend}/tables', fn (string $frontend) =>
    redirect()->route('users.index', [...request()->query(), 'frontend' => $frontend, 'source' => 'eloquent'])->withFragment('two-tables'))
    ->whereIn('frontend', ['react', 'vue', 'vue-reka']);

Route::get('/{frontend}/{source}/members/{user}', fn (string $frontend, string $source, User $user) =>
    view('member', compact('frontend', 'source', 'user')))
    ->whereIn('frontend', ['react', 'vue', 'vue-reka'])
    ->whereIn('source', ['eloquent', 'scout', 'collection', 'array'])
    ->name('users.detail');

Route::post('/{frontend}/users/{source?}', [UsersController::class, 'action'])
    ->whereIn('frontend', ['react', 'vue', 'vue-reka'])->whereIn('source', ['eloquent', 'scout', 'collection', 'array']);
