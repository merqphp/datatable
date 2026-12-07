<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Tables\UserTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Scout\Builder as ScoutBuilder;
use Merq\DataTable\Action;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Table;

class UsersController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $source = $this->sourceName($request);

        $active = fn () => $this->activityTable($source, true);
        $inactive = fn () => $this->activityTable($source, false);
        $refreshActivity = $request->session()->get('refreshActivityTables', false);

        return Inertia::render($request->route('frontend') === 'vue-reka' ? 'Reka/Users' : 'Users', [
            'source' => $source,
            'active' => $refreshActivity ? Inertia::always($active) : $active,
            'inactive' => $refreshActivity ? Inertia::always($inactive) : $inactive,
            'users' => fn () => $this->directory($request),
        ]);
    }

    public function action(Request $request): RedirectResponse
    {
        $this->directory($request)->runAction($request);

        return redirect()->to($request->fullUrl(), 303)->with('refreshActivityTables', true);
    }

    protected function sourceName(Request $request): string
    {
        $source = $request->route('source') ?? $request->query('source');

        return in_array($source, ['scout', 'collection', 'array'], true) ? $source : 'eloquent';
    }

    protected function users(string $source, ?bool $active = null): Builder|ScoutBuilder|Collection|array
    {
        $query = $source === 'scout' ? User::search() : User::query();
        $query->orderBy('id');
        if ($active !== null) {
            $query->where('active', $active);
        }

        return match ($source) {
            'array' => $query->get()->keyBy('id')->toArray(),
            'collection' => $query->get(),
            default => $query,
        };
    }

    protected function activityTable(string $source, bool $active): Table
    {
        return Table::make($this->users($source, $active))
            ->withQueryPrefix($active ? 'active_' : 'inactive_')
            ->keyBy('id')
            ->selectable()
            ->column(Text::make('Name')->sortable())
            ->searchable(['name'])
            ->perPageOptions([2, 5, 10]);
    }

    protected function directory(Request $request): UserTable
    {
        $source = $this->sourceName($request);
        $users = $this->users($source);

        return UserTable::make($users)
            ->rememberLayout('users.directory')
            ->action(Action::link('detail', 'Open detail', fn ($user) => route('users.detail', [
                'frontend' => $request->route('frontend'), 'source' => $source, 'user' => data_get($user, 'id'),
            ])))
            ->action(Action::server('deactivate', 'Deactivate selected', function (LazyCollection $records) {
                // Snapshot the keys before an update can change membership of a filtered result.
                DB::transaction(function () use ($records) {
                    $ids = $records->keys()->all();
                    foreach (array_chunk($ids, 500) as $chunk) {
                        User::query()->whereKey($chunk)->where('active', true)->update(['active' => false]);
                    }
                });
            })->bulk()->confirm('Deactivate the selected users?'))
            ->selectionScope('users:'.$source)
            ->keyBy('id')
            ->highlight(fn ($user) => data_get($user, 'active') ? null : 'inactive')
            ->mapResource(fn ($user) => ['id' => data_get($user, 'id'), 'name' => data_get($user, 'name')])
            ->selectable(fn ($user) => (bool) data_get($user, 'active'))
            ->searchable(['name', 'email', 'team'])
            ->cursorPaginate($users instanceof Builder && $request->query('pagination') === 'cursor')
            ->perPageOptions([2, 5, 10, 25])->defaultPerPage(10)
            ->withQueryPrefix($request->boolean('prefixed') ? 'users_' : null);
    }
}
