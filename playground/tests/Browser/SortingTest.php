<?php

use App\Models\User;

it('cycles column sorting while preserving filters and resetting only the table page', function (string $frontend) {
    foreach (['Bravo', 'Delta', 'Alpha', 'Charlie'] as $name) {
        User::factory()->create(['name' => $name, 'team' => 'Design']);
    }

    /**
     * Filtered directory opened on the second page of the scoped table.
     */
    $page = visit("/{$frontend}/users?prefixed=1&users_page=2&users_limit=2&users_team[]=Design&page=7")
        ->assertSee('Page 2 of 2')
        ->assertMissing('th[aria-sort]')
        ->assertDontSee('Bravo');

    $page->click('th button:has-text("Name")')
        ->assertQueryStringHas('users_sort_by', 'name')
        ->assertQueryStringHas('users_sort_direction', 'asc')
        ->assertAttribute('th[aria-sort]', 'aria-sort', 'ascending')
        ->assertSee('Page 1 of 2')
        ->assertSee('Alpha')
        ->assertSee('Bravo')
        ->assertQueryStringMissing('users_page')
        ->assertQueryStringHas('page', '7')
        ->assertScript("new URLSearchParams(location.search).get('users_team[]') ?? new URLSearchParams(location.search).get('users_team[0]')", 'Design')
        ->click('th button:has-text("Name")')
        ->assertQueryStringHas('users_sort_direction', 'desc')
        ->assertSee('Charlie')
        ->assertSee('Delta')
        ->assertAttribute('th[aria-sort]', 'aria-sort', 'descending')
        ->click('th button:has-text("Name")')
        ->assertQueryStringMissing('users_sort_by')
        ->assertQueryStringMissing('users_sort_direction')
        ->assertMissing('th[aria-sort]')
        ->assertSee('Bravo')
        ->assertSee('Delta')
        ->click('th button:has-text("Projects")')
        ->assertQueryStringHas('users_sort_by', 'projects')
        ->click('th button:has-text("Name")')
        ->assertQueryStringHas('users_sort_by', 'name')
        ->assertCount('th[aria-sort]', 1)
        ->assertNoJavaScriptErrors();
})->with('frontends');
