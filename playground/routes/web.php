<?php

use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Filters\Select;
use Merq\DataTable\Table;

Route::redirect('/', '/react/users');

Route::get('/{frontend}/users', UsersController::class)
    ->whereIn('frontend', ['react', 'vue', 'vue-reka'])
    ->name('users.index');

Route::get('/{frontend}/composition', fn (string $frontend) => Inertia::render($frontend === 'vue-reka' ? 'Reka/Composition' : 'Composition', [
    'table' => Table::make(['ada' => ['name' => 'Ada Lovelace', 'status' => 'active']])
        ->column(Text::make('Name'))
        ->searchable(['name'])
        ->filter(Select::make('Status', 'status')->options(['active' => 'Active']))
        ->paginate(false),
]))
    ->whereIn('frontend', ['react', 'vue', 'vue-reka'])
    ->name('composition');
