<?php

use App\Http\Controllers\UsersController;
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
        ->column(Text::make('Name'))
        ->searchable(['name'])
        ->filter(Select::make('Status', 'status')->options(['active' => 'Active']))
        ->paginate(false),
]))
    ->whereIn('frontend', ['react', 'vue', 'vue-reka'])
    ->name('composition');
