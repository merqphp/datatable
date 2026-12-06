<?php

namespace Database\Seeders;

use App\Models\User;
use App\Tables\UserTable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Populate the directory with records for testing search, filters and sorting.
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Ada Lovelace', 'email' => 'ada@example.com'],
            ['name' => 'Grace Hopper', 'email' => 'grace@example.com'],
            ['name' => 'Margaret Hamilton', 'email' => 'margaret@example.com'],
        ] as $user) {
            User::firstOrCreate(
                ['email' => $user['email']],
                [...$user, 'password' => 'password'],
            );
        }

        $firstNames = ['Lena', 'Omar', 'Nora', 'Maya', 'Elias', 'Samir', 'Iris', 'Theo'];
        $lastNames = ['Chen', 'Novak', 'Silva', 'Rossi', 'Khan', 'Morgan'];
        $start = CarbonImmutable::parse('2025-01-06');
        $password = Hash::make('password');

        foreach ($lastNames as $group => $last) {
            foreach ($firstNames as $position => $first) {
                $index = $group * count($firstNames) + $position;
                $joined = $start->addDays($index * 13);
                User::firstOrCreate(
                    ['email' => strtolower("{$first}.{$last}@example.test")],
                    [
                        'name' => "{$first} {$last}",
                        'team' => UserTable::TEAMS[($group + $position) % count(UserTable::TEAMS)],
                        'projects' => ($index * 7) % 19,
                        'active' => $index % 5 !== 0,
                        'email_verified_at' => $index % 3 === 0 ? null : $joined->addDay(),
                        'created_at' => $joined,
                        'password' => $password,
                    ],
                );
            }
        }
    }
}
