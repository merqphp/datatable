<?php

use App\Models\User;

it('paginates each source through Inertia and resets the page when its size changes', function (string $frontend, string $source) {
    foreach (range(1, 6) as $number) {
        User::factory()->create([
            'name' => sprintf('User %02d', $number),
            'email' => "user{$number}@example.com",
        ]);
    }

    $page = visit("/{$frontend}/users/{$source}?limit=2&keep=example")
        ->assertSeeIn('#directory', 'User 01')
        ->assertSeeIn('#directory', 'User 02')
        ->assertDontSeeIn('#directory', 'User 03')
        ->assertCount('#directory tbody > tr', 2)
        ->assertSeeIn('#directory', 'Page 1 of 3')
        ->assertButtonDisabled('#directory button:text-is("Previous")');

    $page->script(<<<'JS'
        window.paginationDocument = document;
        document.addEventListener('inertia:before', (event) => {
            window.paginationReloadOnly = event.detail.visit.only;
        });
        JS);

    $page->click('#directory button:text-is("Next")')
        ->assertSeeIn('#directory', 'User 03')
        ->assertSeeIn('#directory', 'User 04')
        ->assertDontSeeIn('#directory', 'User 01')
        ->assertCount('#directory tbody > tr', 2)
        ->assertSeeIn('#directory', 'Page 2 of 3')
        ->assertQueryStringHas('page', '2')
        ->assertQueryStringHas('limit', '2')
        ->assertPathIs("/{$frontend}/users/{$source}")
        ->assertQueryStringHas('keep', 'example')
        ->assertScript('window.paginationDocument === document')
        ->assertScript('window.paginationReloadOnly', ['users']);

    $page->click('#directory button:text-is("Previous")')
        ->assertSeeIn('#directory', 'Page 1 of 3')
        ->assertSeeIn('#directory', 'User 01')
        ->assertButtonDisabled('#directory button:text-is("Previous")')
        ->assertQueryStringHas('page', '1')
        ->assertButtonDisabled('#directory button:text-is("First")')
        ->click('#directory button:text-is("Last")')
        ->assertSeeIn('#directory', 'Page 3 of 3')
        ->assertButtonDisabled('#directory button:text-is("Last")')
        ->click('#directory button:text-is("First")')
        ->assertSeeIn('#directory', 'Page 1 of 3')
        ->click('#directory button:text-is("Next")')
        ->assertSeeIn('#directory', 'Page 2 of 3');

    $page->click('#directory button:text-is("Next")')
        ->assertSeeIn('#directory', 'User 05')
        ->assertSeeIn('#directory', 'User 06')
        ->assertSeeIn('#directory', 'Page 3 of 3')
        ->assertButtonDisabled('#directory button:text-is("Next")');

    $page->click('#directory button:text-is("Previous")')
        ->assertSeeIn('#directory', 'Page 2 of 3')
        ->assertSeeIn('#directory', 'User 03')
        ->assertDontSeeIn('#directory', 'User 05');

    $page->select('#directory select[aria-label="Rows per page"]', '5')
        ->assertSeeIn('#directory', 'Page 1 of 2')
        ->assertSeeIn('#directory', 'User 01')
        ->assertSeeIn('#directory', 'User 05')
        ->assertDontSeeIn('#directory', 'User 06')
        ->assertCount('#directory tbody > tr', 5)
        ->assertQueryStringMissing('page')
        ->assertQueryStringHas('limit', '5')
        ->assertPathIs("/{$frontend}/users/{$source}")
        ->assertQueryStringHas('keep', 'example')
        ->assertButtonDisabled('#directory button:text-is("Previous")')
        ->assertScript('window.paginationDocument === document')
        ->assertNoJavaScriptErrors();

    $page->back()
        ->assertSeeIn('#directory', 'Page 2 of 3')
        ->assertSeeIn('#directory', 'User 03')
        ->assertCount('#directory tbody > tr', 2)
        ->assertSelected('#directory select[aria-label="Rows per page"]', '2')
        ->assertNoJavaScriptErrors();
})->with('frontends')->with(['eloquent', 'scout', 'collection', 'array']);

it('resets only its own page and retains unrelated query data', function (string $frontend) {
    User::factory()->count(6)->sequence(
        fn ($sequence) => ['name' => 'User '.($sequence->index + 1)],
    )->create();

    $page = visit("/{$frontend}/users?prefixed=1&users_page=2&users_limit=2&page=7&limit=25&filters[status]=active")
        ->assertSeeIn('#directory', 'Page 2 of 3')
        ->assertSeeIn('#directory', 'User 3');

    $page->click('#directory button:text-is("Next")')
        ->assertSeeIn('#directory', 'Page 3 of 3')
        ->assertQueryStringHas('users_page', '3')
        ->assertQueryStringHas('page', '7');

    $page->select('#directory select[aria-label="Rows per page"]', '5')
        ->assertSeeIn('#directory', 'Page 1 of 2')
        ->assertCount('#directory tbody > tr', 5)
        ->assertQueryStringMissing('users_page')
        ->assertQueryStringHas('users_limit', '5')
        ->assertQueryStringHas('page', '7')
        ->assertQueryStringHas('limit', '25')
        ->assertScript('new URLSearchParams(location.search).get("filters[status]")', 'active')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('returns to an available page after its last row is deleted', function (string $frontend) {
    $users = User::factory()->count(5)->sequence(
        fn ($sequence) => ['name' => 'User '.($sequence->index + 1)],
    )->create();

    $page = visit("/{$frontend}/users?page=3&limit=2")
        ->assertSeeIn('#directory', 'User 5')
        ->assertSeeIn('#directory', 'Page 3 of 3')
        ->assertCount('#directory tbody > tr', 1);

    $users->last()->delete();

    $page->click('Reload users')
        ->assertSeeIn('#directory', 'User 3')
        ->assertSeeIn('#directory', 'User 4')
        ->assertDontSeeIn('#directory', 'User 5')
        ->assertSeeIn('#directory', 'Page 2 of 2')
        ->assertCount('#directory tbody > tr', 2)
        ->assertButtonDisabled('#directory button:text-is("Next")')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('navigates cursor results and resets only its own cursor on table changes', function (string $frontend) {
    User::factory()->count(5)->sequence(
        fn ($sequence) => ['name' => 'User '.($sequence->index + 1)],
    )->create();

    $page = visit("/{$frontend}/users?pagination=cursor&prefixed=1&users_limit=2&cursor=other")
        ->assertSeeIn('#directory', 'User 1')
        ->assertButtonDisabled('#directory button:text-is("Previous")')
        ->assertMissing('#directory nav[aria-label="Table pagination"] button:has-text("First")')
        ->assertMissing('input[aria-label="Page number"]')
        ->assertMissing('#directory nav[aria-label="Table pagination"] button:has-text("Go to")')
        ->assertDontSeeIn('#directory', 'Page 1 of')
        ->assertDontSeeIn('#directory', 'of 5 rows')
        ->click('#directory button:text-is("Next")')
        ->assertSeeIn('#directory', 'User 3')
        ->click('#directory button:text-is("Next")')
        ->assertSeeIn('#directory', 'User 5')
        ->assertButtonDisabled('#directory button:text-is("Next")')
        ->click('#directory button:text-is("Previous")')
        ->assertSeeIn('#directory', 'User 3');

    $page->click('#directory th button:has-text("Name")')
        ->assertSeeIn('#directory', 'User 1')
        ->assertQueryStringMissing('users_cursor')
        ->click('#directory button:text-is("Next")')
        ->assertSeeIn('#directory', 'User 3')
        ->fill('#directory input[type="search"]', 'User 5')
        ->assertSeeIn('#directory', 'User 5')
        ->assertQueryStringMissing('users_cursor')
        ->assertButtonDisabled('#directory button:text-is("Previous")')
        ->fill('#directory input[type="search"]', '')
        ->assertSeeIn('#directory', 'User 1')
        ->click('#directory button:text-is("Next")')
        ->assertSeeIn('#directory', 'User 3')
        ->select('#directory select[aria-label="Rows per page"]', '5')
        ->assertSeeIn('#directory', 'User 1')
        ->assertCount('#directory tbody > tr', 5)
        ->assertQueryStringMissing('users_cursor')
        ->assertQueryStringHas('cursor', 'other')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('jumps to numbered pages and preserves the filtered URL and browser history', function (string $frontend) {
    User::factory()->count(40)->sequence(
        fn ($sequence) => ['name' => sprintf('User %02d', $sequence->index + 1), 'team' => 'Design'],
    )->create();

    $input = 'input[aria-label="Page number"]';
    $trigger = '#directory nav[aria-label="Table pagination"] button:has-text("Go to")';
    $page = visit("/{$frontend}/users?prefixed=1&users_limit=2&users_team[]=Design&users_sort_by=name&users_sort_direction=asc&page=9")
        ->assertSeeIn('#directory', 'Page 1 of 20')
        ->assertMissing($input)
        ->keys($trigger, 'Enter')
        ->assertScript('document.activeElement.getAttribute("aria-label")', 'Page number')
        ->keys($input, 'Escape')
        ->assertScript('document.activeElement.textContent.trim()', 'Go to')
        ->assertMissing($input)
        ->click($trigger)
        ->fill($input, '4')
        ->click('button[type="submit"]:has-text("Go")')
        ->assertMissing($input)
        ->assertSeeIn('#directory', 'User 07')
        ->assertSeeIn('#directory', 'Page 4 of 20')
        ->assertQueryStringHas('users_page', '4');

    $page->click($trigger)->fill($input, '21')->keys($input, 'Enter')
        ->assertSeeIn('#directory', 'Page 4 of 20')
        ->assertScript("document.querySelector('input[aria-label=\"Page number\"]').validity.rangeOverflow")
        ->fill($input, '12')->keys($input, 'Enter')
        ->assertSeeIn('#directory', 'User 23')
        ->assertSeeIn('#directory', 'Page 12 of 20')
        ->assertMissing($input)
        ->assertQueryStringHas('users_page', '12')
        ->assertQueryStringHas('page', '9')
        ->assertQueryStringHas('users_sort_by', 'name')
        ->assertScript('new URLSearchParams(location.search).get("users_team[0]") ?? new URLSearchParams(location.search).get("users_team[]")', 'Design')
        ->back()
        ->assertSeeIn('#directory', 'Page 4 of 20')
        ->assertSeeIn('#directory', 'User 07')
        ->assertNoJavaScriptErrors();
})->with('frontends');
