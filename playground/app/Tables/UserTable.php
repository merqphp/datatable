<?php

namespace App\Tables;

use App\Models\User;
use App\Tables\Columns\Email;
use App\Tables\Filters\Workload;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Laravel\Scout\Builder as ScoutBuilder;
use Merq\DataTable\Action;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\FilterState;
use Merq\DataTable\Filters\Boolean;
use Merq\DataTable\Filters\DateRange;
use Merq\DataTable\Filters\NumberRange;
use Merq\DataTable\Filters\Select;
use Merq\DataTable\Table;

class UserTable extends Table
{
    public const TEAMS = ['Design', 'Engineering', 'Operations', 'Support'];

    public function columns(): array
    {
        return [
            Text::make('Name')->name('name')->defaultWidth(150)->minWidth(120)->maxWidth(320)->sortable()->summarize(fn () => 'Total projects'),
            Email::make('Email')->name('email')->grow()->minWidth(220)->sortable()
                ->link(fn ($user, $email) => 'mailto:'.$email, external: true),
            Text::make('Team')->name('team')->sortable()->link(fn ($user, $team) => request()->fullUrlWithQuery([
                $this->qualifyQueryField('team') => [$team],
                $this->qualifyQueryField('page') => null,
                $this->qualifyQueryField('cursor') => null,
            ])),
            Text::make('Projects')->name('projects')->defaultWidth(120)->sortable()
                ->summarize(fn (Builder|Collection $users) => $users->sum('projects'), all: true),
            Text::make('Joined', function ($user) {
                $joined = data_get($user, 'created_at');

                return $joined instanceof DateTimeInterface ? $joined->format('Y-m-d') : substr((string) $joined, 0, 10);
            })->name('joined')->defaultWidth(128)->sortable('created_at'),
            Text::make('Activity', fn ($user) => data_get($user, 'active') ? 'Active' : 'Inactive')->fixedWidth(112),
            Text::make('Verification', fn ($user) => data_get($user, 'email_verified_at') ? 'Verified' : 'Unverified'),
            Text::make('Verified on', fn ($user) => substr((string) data_get($user, 'email_verified_at'), 0, 10))
                ->name('verified_on')->sortable('email_verified_at')->displayWhen(self::showVerificationDate(...)),
        ];
    }

    public function filters(): array
    {
        return [
            Select::make('Team', 'team')->options(array_combine(self::TEAMS, self::TEAMS))->multiple(),
            Boolean::make('Active', 'active'),
            Select::make('Verification', 'email_verified_at')->name('verification')
                ->options(['verified' => 'Verified', 'unverified' => 'Unverified'])
                ->using(function (Builder|ScoutBuilder|Collection $source, string $value) {
                    if ($source instanceof ScoutBuilder) {
                        return $source->where('email_verified_at', $value === 'verified' ? '!=' : '=', null);
                    }

                    return $value === 'verified'
                        ? $source->whereNotNull('email_verified_at')
                        : $source->whereNull('email_verified_at');
                }),
            DateRange::make('Verified on', 'email_verified_at')->name('verified_on')->displayWhen(self::showVerificationDate(...)),
            NumberRange::make('Projects', 'projects'),
            Workload::make('Workload', 'workload'),
            DateRange::make('Joined', 'created_at')->name('joined'),
        ];
    }

    public function actions(): array
    {
        return [
            Action::server('deactivate', 'Deactivate selected', function (LazyCollection $records) {
                // Snapshot the keys before an update can change membership of a filtered result.
                DB::transaction(function () use ($records) {
                    $ids = $records->keys()->all();
                    foreach (array_chunk($ids, 500) as $chunk) {
                        User::query()->whereKey($chunk)->where('active', true)->update(['active' => false]);
                    }
                });
            })->bulk()->confirm('Deactivate the selected users?'),
        ];
    }

    private static function showVerificationDate(FilterState $filters): bool
    {
        return $filters->value('verification') === 'verified';
    }
}
