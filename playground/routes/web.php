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
        ->column(Text::make('Name'))
        ->searchable(['name'])
        ->filter(Select::make('Status', 'status')->options(['active' => 'Active']))
        ->paginate(false),
]))
    ->whereIn('frontend', ['react', 'vue', 'vue-reka'])
    ->name('composition');

Route::get('/{frontend}/tables', function (string $frontend) {
    $directory = fn (bool $active, string $prefix) => Table::make(User::query()->where('active', $active)->orderBy('id'))
        ->withQueryPrefix($prefix)
        ->selectable()
        ->column(Text::make('Name')->sortable())
        ->searchable(['name'])
        ->perPageOptions([2, 5, 10]);

    return Inertia::render('Tables', [
        'frontend' => $frontend,
        'active' => fn () => $directory(true, 'active_'),
        'inactive' => fn () => $directory(false, 'inactive_'),
    ]);
})->whereIn('frontend', ['react', 'vue', 'vue-reka'])->name('tables');
