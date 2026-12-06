<?php

namespace App\Tables;

use App\Tables\Columns\Email;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Filters\Boolean;
use Merq\DataTable\Filters\DateRange;
use Merq\DataTable\Filters\NumberRange;
use Merq\DataTable\Filters\Select;
use Merq\DataTable\Table;

class UserTable extends Table
{
    /**
     * Team choices shared by the directory filter and seed data.
     */
    public const TEAMS = ['Design', 'Engineering', 'Operations', 'Support'];

    /**
     * Define the columns shown in the user directory.
     */
    public function columns(): array
    {
        return [
            Text::make('Name')->name('name')->sortable(),
            Email::make('Email')->name('email')->sortable(),
            Text::make('Team')->name('team')->sortable(),
            Text::make('Projects')->name('projects')->sortable(),
            Text::make('Joined', function ($user) {
                $joined = data_get($user, 'created_at');

                return $joined instanceof DateTimeInterface ? $joined->format('Y-m-d') : substr((string) $joined, 0, 10);
            })->name('joined')->sortable('created_at'),
            Text::make('Activity', fn ($user) => data_get($user, 'active') ? 'Active' : 'Inactive'),
            Text::make('Verification', fn ($user) => data_get($user, 'email_verified_at') ? 'Verified' : 'Unverified'),
        ];
    }

    /**
     * Define the filters available in the user directory.
     */
    public function filters(): array
    {
        return [
            Select::make('Team', 'team')->options(array_combine(self::TEAMS, self::TEAMS))->multiple(),
            Boolean::make('Active', 'active'),
            Select::make('Verification', 'email_verified_at')->name('verification')
                ->options(['verified' => 'Verified', 'unverified' => 'Unverified'])
                ->using(fn (Builder|Collection $source, string $value) => $value === 'verified'
                    ? $source->whereNotNull('email_verified_at')
                    : $source->whereNull('email_verified_at')),
            NumberRange::make('Projects', 'projects'),
            DateRange::make('Joined', 'created_at')->name('joined'),
        ];
    }
}
