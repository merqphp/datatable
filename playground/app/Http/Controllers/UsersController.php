<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Tables\UserTable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UsersController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $query = User::query()->orderBy('id');
        $users = match ($request->query('source')) {
            'array' => $query->get()->keyBy('id')->toArray(),
            'collection' => $query->get(),
            default => $query,
        };

        return Inertia::render($request->route('frontend') === 'vue-reka' ? 'Reka/Users' : 'Users', [
            'users' => UserTable::make($users)->searchable(['name', 'email', 'team'])
                ->cursorPaginate($users === $query && $request->query('pagination') === 'cursor')
                ->perPageOptions([2, 5, 10, 25])->defaultPerPage(10)
                ->withQueryPrefix($request->boolean('prefixed') ? 'users_' : null),
        ]);
    }
}
