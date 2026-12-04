<?php

use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/react/users');

Route::get('/{frontend}/users', UsersController::class)
    ->whereIn('frontend', ['react', 'vue', 'vue-reka'])
    ->name('users.index');

Route::get('/{frontend}/composition', fn (string $frontend) => Inertia::render($frontend === 'vue-reka' ? 'Reka/Composition' : 'Composition'))
    ->whereIn('frontend', ['react', 'vue', 'vue-reka'])
    ->name('composition');
