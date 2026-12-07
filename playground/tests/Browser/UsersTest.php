<?php

use App\Models\User;

it('opens each data source and keeps the selected source when switching frontends', function () {
    $page = visit('/')->assertPathIs('/react/users/eloquent');

    foreach (['react' => 'React', 'vue' => 'Vue · UI SDK', 'vue-reka' => 'Vue · Reka UI'] as $frontend => $label) {
        $page->click($label)->assertPathIs("/{$frontend}/users/eloquent");

        foreach (['Scout', 'Collection', 'Eloquent'] as $source) {
            $page->click($source)
                ->assertPathIs("/{$frontend}/users/".strtolower($source))
                ->assertCount('nav[aria-label="Frontend"] a', 3)
                ->assertPresent('table[aria-label="Active users"]')
                ->assertPresent('table[aria-label="Inactive users"]')
                ->assertAttribute("nav[aria-label='Data source'] a:has-text('{$source}')", 'aria-current', 'page');
        }
    }

    $page->click('Scout')->click('React')->assertPathIs('/react/users/scout')->assertNoJavaScriptErrors();
});

it('renders shared backend data and refreshes it through Inertia', function (string $frontend) {
    $ada = User::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    $page = visit("/{$frontend}/users")
        ->assertSeeIn('#directory', 'Ada Lovelace')
        ->assertSeeIn('#directory', 'ada@example.com')
        ->assertAttribute('#directory tbody a[href^="mailto:"]', 'href', 'mailto:ada@example.com')
        ->assertDontSeeIn('#directory', 'Grace Hopper');

    User::factory()->create([
        'name' => 'Grace Hopper',
        'email' => 'grace@example.com',
    ]);

    $ada->update(['email' => 'ada.lovelace@example.com']);

    $page->click('Reload users')
        ->assertSeeIn('#directory', 'Ada Lovelace')
        ->assertSeeIn('#directory', 'ada.lovelace@example.com')
        ->assertAttribute('#directory tbody tr:first-child a[href^="mailto:"]', 'href', 'mailto:ada.lovelace@example.com')
        ->assertDontSeeIn('#directory', 'ada@example.com')
        ->assertSeeIn('#directory', 'Grace Hopper')
        ->assertSeeIn('#directory', 'grace@example.com')
        ->assertPathIs("/{$frontend}/users")
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('keeps column headings when rows are added and removed', function (string $frontend) {
    $page = visit("/{$frontend}/users")
        ->assertSee('Name')
        ->assertSee('Email')
        ->assertSeeIn('#directory', 'No records yet.')
        ->assertMissing('#directory tbody tr');

    $user = User::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    $page->click('Reload users')
        ->assertSeeIn('#directory', 'Ada Lovelace')
        ->assertSeeIn('#directory', 'ada@example.com')
        ->assertDontSeeIn('#directory', 'No records yet.');

    $user->delete();

    $page->click('Reload users')
        ->assertSee('Name')
        ->assertSee('Email')
        ->assertSeeIn('#directory', 'No records yet.')
        ->assertDontSeeIn('#directory', 'Ada Lovelace')
        ->assertMissing('#directory tbody tr')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('recovers from empty results and restores the scoped empty state from history', function (string $frontend) {
    $url = "/{$frontend}/users?prefixed=1&users_search=missing&users_active=0&users_sort_by=name&users_sort_direction=desc&users_limit=2&users_page=9&search=other";
    $page = visit($url)
        ->assertSeeIn('#directory', 'No records yet.')
        ->assertDontSeeIn('#directory', 'No matching records.')
        ->assertDontSee('Clear search and filters');

    User::factory()->create(['name' => 'Ada', 'active' => true]);
    $page->click('Reload users')
        ->assertSeeIn('#directory', 'No matching records.')
        ->assertDontSeeIn('#directory', 'No records yet.')
        ->click('Clear search and filters')
        ->assertSeeIn('#directory', 'Ada')
        ->assertDontSeeIn('#directory', 'No matching records.')
        ->assertValue('#directory input[type="search"]', '')
        ->assertQueryStringMissing('users_search')
        ->assertQueryStringMissing('users_active')
        ->assertQueryStringMissing('users_page')
        ->assertQueryStringHas('users_sort_by', 'name')
        ->assertQueryStringHas('users_sort_direction', 'desc')
        ->assertQueryStringHas('users_limit', '2')
        ->assertQueryStringHas('search', 'other');

    $page->back()
        ->assertSeeIn('#directory', 'No matching records.')
        ->assertValue('#directory input[type="search"]', 'missing')
        ->click('Clear filters')
        ->assertQueryStringMissing('users_active')
        ->assertQueryStringHas('users_search', 'missing')
        ->assertSeeIn('#directory', 'No matching records.')
        ->click('Clear search and filters')
        ->assertSeeIn('#directory', 'Ada')
        ->assertQueryStringMissing('users_search')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('links a team through Inertia and exposes inactive rows to the application theme', function (string $frontend) {
    User::factory()->create(['name' => 'Ada', 'team' => 'Design', 'active' => false]);
    User::factory()->create(['name' => 'Ben', 'team' => 'Support', 'active' => true]);

    $page = visit("/{$frontend}/users/eloquent?prefixed=1")
        ->assertPresent('#directory tr[data-highlight="inactive"] td:text-is("Ada")')
        ->assertMissing('#directory tr[data-highlight] td:text-is("Ben")');

    $page->script('window.tableNavigationMarker = true');
    $page->click('#directory tbody a:text-is("Design")')
        ->assertMissing('#directory tbody td:text-is("Ben")')
        ->assertPresent('#directory tbody td:text-is("Ada")')
        ->assertScript('window.tableNavigationMarker === true')
        ->assertQueryStringHas('prefixed', '1')
        ->assertNoJavaScriptErrors();
})->with('frontends');
