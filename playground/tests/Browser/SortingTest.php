<?php

use App\Models\User;

it('cycles column sorting while preserving filters and resetting only the table page', function (string $frontend) {
    foreach (['Bravo', 'Delta', 'Alpha', 'Charlie'] as $name) {
        User::factory()->create(['name' => $name, 'team' => 'Design']);
    }

    $page = visit("/{$frontend}/users?prefixed=1&users_page=2&users_limit=2&users_team[]=Design&page=7")
        ->assertSeeIn('#directory', 'Page 2 of 2')
        ->assertMissing('#directory th[aria-sort]')
        ->assertDontSeeIn('#directory', 'Bravo');

    $page->click('#directory th button:has-text("Name")')
        ->assertQueryStringHas('users_sort_by', 'name')
        ->assertQueryStringHas('users_sort_direction', 'asc')
        ->assertAttribute('#directory th[aria-sort]', 'aria-sort', 'ascending')
        ->assertSeeIn('#directory', 'Page 1 of 2')
        ->assertSeeIn('#directory', 'Alpha')
        ->assertSeeIn('#directory', 'Bravo')
        ->assertQueryStringMissing('users_page')
        ->assertQueryStringHas('page', '7')
        ->assertScript("new URLSearchParams(location.search).get('users_team[]') ?? new URLSearchParams(location.search).get('users_team[0]')", 'Design')
        ->click('#directory th button:has-text("Name")')
        ->assertQueryStringHas('users_sort_direction', 'desc')
        ->assertSeeIn('#directory', 'Charlie')
        ->assertSeeIn('#directory', 'Delta')
        ->assertAttribute('#directory th[aria-sort]', 'aria-sort', 'descending')
        ->click('#directory th button:has-text("Name")')
        ->assertQueryStringMissing('users_sort_by')
        ->assertQueryStringMissing('users_sort_direction')
        ->assertMissing('#directory th[aria-sort]')
        ->assertSeeIn('#directory', 'Bravo')
        ->assertSeeIn('#directory', 'Delta')
        ->click('#directory th button:has-text("Projects")')
        ->assertQueryStringHas('users_sort_by', 'projects')
        ->click('#directory th button:has-text("Name")')
        ->assertQueryStringHas('users_sort_by', 'name')
        ->assertCount('#directory th[aria-sort]', 1)
        ->assertNoJavaScriptErrors();
})->with('frontends');
