<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Filters\Select;
use Merq\DataTable\Table;

it('combines search and a select filter, resets its page and restores history', function (string $frontend) {
    User::factory()->create(['name' => 'Taylor One']);
    User::factory()->unverified()->create(['name' => 'Taylor Two']);
    User::factory()->create(['name' => 'Someone Else']);

    $page = visit("/{$frontend}/users?prefixed=1&users_page=2&users_limit=2&keep=yes")
        ->assertSeeIn('#directory', 'Someone Else')
        ->assertDontSee('Clear filters');

    $page->fill('#directory input[type="search"]', 'Taylor')
        ->click('button[data-filter="verification"]')
        ->check('input[value="unverified"]')
        ->keys('input[value="unverified"]', 'Escape')
        ->assertSeeIn('#directory', 'Taylor Two')
        ->assertDontSeeIn('#directory', 'Taylor One')
        ->assertDontSeeIn('#directory', 'Someone Else')
        ->assertQueryStringHas('users_search', 'Taylor')
        ->assertQueryStringHas('users_verification', 'unverified')
        ->assertQueryStringMissing('users_page')
        ->assertQueryStringHas('keep', 'yes');

    $page->click('Clear filters')
        ->assertSeeIn('#directory', 'Taylor One')
        ->assertSeeIn('#directory', 'Taylor Two')
        ->assertDontSeeIn('#directory', 'Someone Else')
        ->assertDontSee('Clear filters')
        ->assertQueryStringMissing('users_verification')
        ->assertQueryStringHas('users_search', 'Taylor');

    $page->back()
        ->assertSeeIn('#directory', 'Taylor Two')
        ->assertDontSeeIn('#directory', 'Taylor One')
        ->assertValue('#directory input[type="search"]', 'Taylor')
        ->click('button[data-filter="verification"]')
        ->assertChecked('input[value="unverified"]')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('restores a bookmarked multiple selection and replaces its full set of values', function (string $frontend) {
    Route::middleware('web')->get('/{frontend}/filter-test', fn (string $frontend) =>
        Inertia::render($frontend === 'vue-reka' ? 'Reka/Users' : 'Users', [
            'source' => 'collection',
            'users' => Table::make([
                ['name' => 'First row', 'status' => 'open'],
                ['name' => 'Second row', 'status' => 'paid'],
                ['name' => 'Third row', 'status' => 'closed'],
            ])->addColumn(Text::make('Name'))->addFilter(
                Select::make('Status', 'status')->multiple()
                    ->options(['open' => 'Open', 'paid' => 'Paid', 'closed' => 'Closed'])
            ),
        ]));

    $page = visit("/{$frontend}/filter-test?status[0]=open&status[1]=paid")
        ->assertMissing('#directory input[type="search"]')
        ->assertSeeIn('#directory', 'First row')
        ->assertSeeIn('#directory', 'Second row')
        ->assertDontSeeIn('#directory', 'Third row')
        ->assertSee('Open, Paid')
        ->keys('button[data-filter="status"]', 'Enter')
        ->assertChecked('input[value="open"]')
        ->assertChecked('input[value="paid"]');

    $page->uncheck('input[value="open"]')
        ->fill('input[aria-label="Find Status options"]', 'clos')
        ->assertMissing('input[value="paid"]')
        ->check('input[value="closed"]')
        ->keys('input[value="closed"]', 'Escape')
        ->assertAttribute('button[data-filter="status"]', 'aria-expanded', 'false')
        ->assertScript('document.activeElement.dataset.filter', 'status')
        ->assertDontSeeIn('#directory', 'First row')
        ->assertSeeIn('#directory', 'Second row')
        ->assertSeeIn('#directory', 'Third row');

    $page->click('Clear filters')
        ->assertSeeIn('#directory', 'First row')
        ->assertSeeIn('#directory', 'Second row')
        ->assertSeeIn('#directory', 'Third row')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('combines the directory filters and restores both range inputs from history', function (string $frontend) {
    $this->seed();
    $page = visit("/{$frontend}/users?prefixed=1&keep=yes")
        ->assertSeeIn('#directory', 'Page 1 of 6')
        ->assertCount('#directory thead > tr > th', 9)
        ->assertCount('#directory tbody > tr', 10);

    $page->click('button[data-filter="team"]')
        ->check('input[value="Design"]')
        ->check('input[value="Engineering"]')
        ->click('button[data-filter="active"]')
        ->check('input[value="0"]')
        ->click('button[data-filter="projects"]')
        ->fill('input[name="users_projects[from]"]', '10')
        ->click('button[data-filter="joined"]')
        ->fill('input[name="users_joined[from]"]', '2025-03-01')
        ->fill('input[name="users_joined[to]"]', '2025-07-20')
        ->assertSeeIn('#directory', 'Samir Chen')
        ->assertSeeIn('#directory', 'Theo Novak')
        ->assertCount('#directory tbody > tr', 2)
        ->assertQueryStringHas('keep', 'yes');

    $page->click('button[data-filter="projects"]')
        ->fill('input[name="users_projects[to]"]', '10')
        ->assertDontSeeIn('#directory', 'Samir Chen')
        ->assertCount('#directory tbody > tr', 1)
        ->assertSeeIn('#directory', 'Theo Novak');

    $page->click('Clear filters')
        ->assertCount('#directory tbody > tr', 10)
        ->assertDontSee('Clear filters')
        ->assertScript('Array.from(new URLSearchParams(location.search).keys()).some(key => key.startsWith("users_"))', false);

    $page->back()
        ->assertCount('#directory tbody > tr', 1)
        ->assertSeeIn('#directory', 'Theo Novak')
        ->click('button[data-filter="projects"]')
        ->assertValue('input[name="users_projects[from]"]', '10')
        ->assertValue('input[name="users_projects[to]"]', '10')
        ->click('button[data-filter="joined"]')
        ->assertValue('input[name="users_joined[to]"]', '2025-07-20')
        ->click('Clear selection')
        ->assertAttribute('button[data-filter="joined"]', 'aria-expanded', 'false')
        ->assertScript('Array.from(new URLSearchParams(location.search).keys()).some(key => key.startsWith("users_joined"))', false)
        ->assertQueryStringHas('users_active', '0')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('changes numeric and calendar comparisons and restores them from history', function (string $frontend) {
    foreach ([0, 5, 10] as $i => $projects) {
        User::factory()->create([
            'name' => 'Member '.$projects,
            'projects' => $projects,
            'created_at' => '2026-03-0'.($i + 1).' 23:59:59',
        ]);
    }

    $comparison = '[role="dialog"] select';
    $page = visit("/{$frontend}/users?prefixed=1&keep=yes")
        ->click('button[data-filter="projects"]')
        ->select($comparison, 'gt')
        ->assertMissing('input[name="users_projects[to]"]')
        ->assertDontSee('Clear filters')
        ->fill('input[name="users_projects[value]"]', '5')
        ->assertCount('#directory tbody > tr', 1)
        ->assertSeeIn('#directory', 'Member 10')
        ->select($comparison, 'gte')
        ->assertCount('#directory tbody > tr', 2)
        ->assertSeeIn('#directory', 'Member 5');

    $page->click('button[data-filter="joined"]')
        ->select($comparison, 'lte')
        ->fill('input[name="users_joined[value]"]', '2026-03-02')
        ->assertCount('#directory tbody > tr', 1)
        ->assertSeeIn('#directory', 'Member 5')
        ->select($comparison, 'lt')
        ->assertSeeIn('#directory', 'No matching records.')
        ->keys($comparison, 'Escape')
        ->assertSee('Before 2026-03-02');

    $page->back()
        ->assertCount('#directory tbody > tr', 1)
        ->assertSee('On or before 2026-03-02')
        ->click('button[data-filter="joined"]')
        ->assertSelected($comparison, 'lte')
        ->assertValue('input[name="users_joined[value]"]', '2026-03-02')
        ->select($comparison, 'notBetween')
        ->assertValue('input[name="users_joined[to]"]', '2026-03-02')
        ->assertCount('#directory tbody > tr', 1)
        ->assertSeeIn('#directory', 'Member 10')
        ->click('Clear selection')
        ->assertSeeIn('#directory', 'Member 5')
        ->assertSeeIn('#directory', 'Member 10')
        ->assertQueryStringHas('keep', 'yes')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('shows dependent date controls and clears a previously selected hidden date', function (string $frontend, string $source) {
    User::factory()->create(['name' => 'Verified user', 'email_verified_at' => '2025-01-02']);
    User::factory()->unverified()->create(['name' => 'Pending user']);

    visit("/{$frontend}/users/{$source}?verification=unverified&verified_on[from]=2025-01-01")
        ->assertSeeIn('#directory', 'Pending user')
        ->assertMissing('button[data-filter="verified_on"]')
        ->assertMissing('th:has-text("Verified on")')
        ->click('Clear filters')
        ->assertSeeIn('#directory', 'Verified user')
        ->assertScript('Array.from(new URLSearchParams(location.search).keys()).includes("verified_on[from]")', false)
        ->click('button[data-filter="verification"]')
        ->check('input[value="verified"]')
        ->keys('input[value="verified"]', 'Escape')
        ->assertPresent('button[data-filter="verified_on"]')
        ->assertPresent('th:has-text("Verified on")')
        ->assertSeeIn('#directory', '2025-01-02')
        ->assertDontSeeIn('#directory', 'Pending user')
        ->click('Clear filters')
        ->assertMissing('th:has-text("Verified on")')
        ->assertMissing('button[data-filter="verified_on"]')
        ->assertSeeIn('#directory', 'Pending user')
        ->back()
        ->assertPresent('th:has-text("Verified on")')
        ->assertNoJavaScriptErrors();
})->with('frontends')->with(['eloquent', 'scout', 'collection']);

it('restores, edits and clears an application-defined structured filter', function (string $frontend, string $source) {
    User::factory()->create(['name' => 'Ada', 'active' => true, 'projects' => 0]);
    User::factory()->create(['name' => 'Bea', 'active' => true, 'projects' => 4]);
    User::factory()->create(['name' => 'Cy', 'active' => false, 'projects' => 9]);
    $trigger = 'button[data-filter="workload"]';
    $minimum = '[role="dialog"] input[type="number"]';
    $activity = '[role="dialog"] select';

    visit("/{$frontend}/users/{$source}?prefixed=1&keep=yes&users_workload[activity]=active&users_workload[projects][min]=3")
        ->assertPresent('#directory tbody td:text-is("Bea")')->assertMissing('#directory tbody td:text-is("Ada")')->assertMissing('#directory tbody td:text-is("Cy")')
        ->click($trigger)->assertValue($minimum, '3')->assertValue($activity, 'active')
        ->fill($minimum, '0')->assertPresent('#directory tbody td:text-is("Ada")')->assertMissing('#directory tbody td:text-is("Cy")')
        ->assertScript('new URL(location.href).searchParams.get("users_workload[projects][min]") === "0"')
        ->keys($minimum, 'Escape')
        ->click('Clear filters')->assertPresent('#directory tbody td:text-is("Cy")')->assertDontSee('Clear filters')
        ->assertQueryStringHas('keep', 'yes')
        ->assertScript('!Array.from(new URL(location.href).searchParams.keys()).some(key => key.startsWith("users_workload"))')
        ->click($trigger)->assertValue($activity, 'any')->assertValue($minimum, '')
        ->keys($minimum, 'Escape')->back()
        ->assertMissing('#directory tbody td:text-is("Cy")')->click($trigger)->assertValue($minimum, '0')
        ->click('Clear selection')->assertPresent('#directory tbody td:text-is("Cy")')->assertNoJavaScriptErrors();
})->with('frontends')->with(['eloquent', 'scout', 'collection']);

it('offers a per-filter reset even when a selected option has no summary text', function (string $frontend) {
    Route::middleware('web')->get('/{frontend}/empty-label-test', fn (string $frontend) =>
        Inertia::render($frontend === 'vue-reka' ? 'Reka/Users' : 'Users', [
            'source' => 'collection',
            'users' => Table::make([['name' => 'Ada', 'code' => '0'], ['name' => 'Adam', 'code' => '1']])
                ->addColumn(Text::make('Name'))->searchable(['name'])
                ->addFilter(Select::make('Code', 'code')->options([0 => '', 1 => 'One'])),
        ]));

    visit("/{$frontend}/empty-label-test?code=0&search=Ada")
        ->assertMissing('#directory td:text-is("Adam")')
        ->click('button[data-filter="code"]')
        ->click('[role="dialog"] button:text-is("Clear selection")')
        ->assertMissing('[role="dialog"]')
        ->assertScript('document.activeElement.dataset.filter', 'code')
        ->assertPresent('#directory td:text-is("Adam")')
        ->assertQueryStringHas('search', 'Ada')
        ->assertQueryStringMissing('code')
        ->click('button[data-filter="code"]')
        ->assertMissing('[role="dialog"] button:text-is("Clear selection")')
        ->assertNoJavaScriptErrors();
})->with('frontends');
