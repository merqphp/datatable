<?php

use App\Models\User;

it('preserves the other table across partial reloads, pagination and history', function (string $frontend) {
    User::factory()->create(['name' => 'Ada', 'active' => true]);
    User::factory()->create(['name' => 'Alice', 'active' => true]);
    $ben = User::factory()->create(['name' => 'Ben', 'active' => false]);
    User::factory()->create(['name' => 'Beth', 'active' => false]);
    User::factory()->create(['name' => 'Bea', 'active' => false]);

    $active = 'section[aria-label="Active users"]';
    $inactive = 'section[aria-label="Inactive users"]';
    $search = $active.' input[type="search"]';
    $checkbox = $inactive.' input[aria-label="Select row '.$ben->id.'"]';

    $page = visit("/{$frontend}/users/eloquent?keep=yes")
        ->check($checkbox)
        ->assertPresent($active.' td:text-is("Alice")');

    $ben->update(['name' => 'Benjamin']);
    $page->fill($search, 'Ada')->assertQueryStringHas('active_search', 'Ada')
        ->assertMissing($active.' td:text-is("Alice")')
        ->assertPresent($inactive.' td:text-is("Ben")')
        ->assertChecked($checkbox)
        ->click($inactive.' button:text-is("Next")')
        ->assertPresent($inactive.' td:text-is("Bea")')
        ->assertQueryStringHas('active_search', 'Ada')
        ->assertQueryStringHas('inactive_page', '2')
        ->fill($search, '')->assertPresent($active.' td:text-is("Alice")')
        ->assertQueryStringHas('inactive_page', '2')
        ->assertQueryStringMissing('active_search')
        ->back()->assertValue($search, 'Ada')
        ->assertPresent($inactive.' td:text-is("Bea")')
        ->assertQueryStringHas('active_search', 'Ada')
        ->fill($search, '')->assertPresent($active.' td:text-is("Alice")')
        ->click($inactive.' button:text-is("Previous")')
        ->assertPresent($inactive.' td:text-is("Benjamin")')
        ->assertQueryStringMissing('active_search')
        ->assertQueryStringHas('keep', 'yes')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('keeps pending searches when both tables are edited together', function (string $frontend, string $source) {
    foreach (['Ada' => true, 'Alice' => true, 'Ben' => false, 'Beth' => false] as $name => $active) {
        User::factory()->create(compact('name', 'active'));
    }

    visit("/{$frontend}/users/{$source}")
        ->fill('section[aria-label="Active users"] input[type="search"]', 'Ada')
        ->fill('section[aria-label="Inactive users"] input[type="search"]', 'Ben')
        ->assertQueryStringHas('active_search', 'Ada')->assertQueryStringHas('inactive_search', 'Ben')
        ->assertPresent('section[aria-label="Active users"] td:text-is("Ada")')
        ->assertPresent('section[aria-label="Inactive users"] td:text-is("Ben")')
        ->assertMissing('section[aria-label="Active users"] td:text-is("Alice")')
        ->assertMissing('section[aria-label="Inactive users"] td:text-is("Beth")')
        ->assertNoJavaScriptErrors();
})->with('frontends')->with(['eloquent', 'scout', 'collection']);
