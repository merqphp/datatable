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
        $source = $request->route('source') ?? $request->query('source');
        $source = in_array($source, ['scout', 'collection', 'array'], true) ? $source : 'eloquent';
        $users = match ($source) {
            'scout' => User::search()->orderBy('id'),
            'array' => $query->get()->keyBy('id')->toArray(),
            'collection' => $query->get(),
            default => $query,
        };

        return Inertia::render($request->route('frontend') === 'vue-reka' ? 'Reka/Users' : 'Users', [
            'source' => $source,
            'users' => UserTable::make($users)
                ->selectionScope('users:'.$source)
                ->keyBy('id')
                ->highlight(fn ($user) => data_get($user, 'active') ? null : 'inactive')
                ->mapResource(fn ($user) => ['id' => data_get($user, 'id'), 'name' => data_get($user, 'name')])
                ->selectable(fn ($user) => (bool) data_get($user, 'active'))
                ->searchable(['name', 'email', 'team'])
                ->cursorPaginate($users === $query && $request->query('pagination') === 'cursor')
                ->perPageOptions([2, 5, 10, 25])->defaultPerPage(10)
                ->withQueryPrefix($request->boolean('prefixed') ? 'users_' : null),
        ]);
    }
}
