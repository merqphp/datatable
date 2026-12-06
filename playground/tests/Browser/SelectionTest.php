<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Table;

it('selects the visible page or all matching pages, keeps exceptions and resets when search changes', function (string $frontend, string $source) {
    $ada = User::factory()->create(['name' => 'Ada', 'active' => true]);
    $ben = User::factory()->create(['name' => 'Ben', 'active' => false]);
    $cy = User::factory()->create(['name' => 'Cy', 'active' => true]);
    $di = User::factory()->create(['name' => 'Di', 'active' => true]);
    $box = fn ($user) => 'input[aria-label="Select row '.$user->getKey().'"]';
    $trigger = 'thead button[aria-label^="Row selection."]';
    $page = visit("/{$frontend}/users/{$source}?limit=2")
        ->assertMissing('output')
        ->assertMissing('thead input[type=checkbox]')
        ->assertMissing('input[aria-label="Select all matching records"]')
        ->assertMissing('[role="dialog"]')
        ->keys($trigger, 'Space')
        ->assertSee('Select all')
        ->assertSee('Select visible')
        ->assertNotChecked($box($ada))
        ->keys('[role="dialog"] button:has-text("Select all")', 'Escape')
        ->assertMissing('[role="dialog"]')
        ->assertNotChecked($box($ada))
        ->assertScript('document.activeElement === document.querySelector("thead button")')
        ->click($trigger)->click('Select visible')
        ->assertMissing('[role="dialog"]')
        ->assertChecked($box($ada))
        ->assertNotChecked($box($ben))
        ->click('Next')
        ->assertNotChecked($box($cy))
        ->check($box($cy))
        ->assertAttribute($trigger, 'aria-label', 'Row selection. Partially selected')
        ->click('Previous')
        ->assertChecked($box($ada))
        ->click($trigger)->click('Select all')
        ->assertMissing('[role="dialog"]')
        ->assertAttribute($trigger, 'aria-label', 'Row selection. All selected')
        ->click('Next')
        ->assertChecked($box($di))
        ->uncheck($box($cy))
        ->click('Previous')
        ->assertChecked($box($ada))
        ->assertNotChecked($box($ben))
        ->click('Next')
        ->assertNotChecked($box($cy))
        ->assertChecked($box($di))
        ->click($trigger)->click('Select all')
        ->assertChecked($box($cy))
        ->click($trigger)->click('button:text-is("Select visible")')
        ->assertChecked($box($cy))
        ->assertChecked($box($di))
        ->click($trigger)->click('button:text-is("Select visible")')
        ->assertChecked($box($cy))
        ->assertChecked($box($di))
        ->click('Previous')
        ->assertNotChecked($box($ada))
        ->assertNotChecked($box($ben))
        ->click('Next')
        ->assertChecked($box($cy))
        ->assertChecked($box($di))
        ->click('Previous')
        ->click($trigger)->click('Select all')
        ->click($trigger)->click('Select visible')
        ->assertChecked($box($ada))
        ->assertNotChecked($box($ben))
        ->click('Next')
        ->assertNotChecked($box($cy))
        ->assertNotChecked($box($di))
        ->click('Previous')
        ->assertChecked($box($ada))
        ->fill('input[type="search"]', 'Ada')
        ->assertDontSee('Ben')
        ->assertNotChecked($box($ada))
        ->click($trigger)->click('Select all');

    $ada->update(['active' => false]);
    $page->click('Reload users')
        ->assertScript('document.querySelector("tbody input").disabled')
        ->assertNotChecked($box($ada))
        ->click($trigger)->click('Clear selection')
        ->assertAttribute($trigger, 'aria-label', 'Row selection. None selected')
        ->assertNoJavaScriptErrors();
})->with('frontends')->with(['eloquent', 'scout', 'collection']);

it('seeds uncontrolled selection once and respects eligibility, paging and scope changes', function (string $frontend) {
    Route::middleware('web')->get('/{frontend}/picker-test', fn (string $frontend) =>
        Inertia::render($frontend === 'vue-reka' ? 'Reka/Users' : 'Users', [
            'source' => 'collection',
            'defaultSelection' => [1, 2, 3],
            'users' => Table::make([
                ['id' => 1, 'name' => 'Ada'], ['id' => 2, 'name' => 'Ben'], ['id' => 3, 'name' => 'Cy'],
            ])->keyBy('id')->selectable(fn ($row) => $row['id'] !== 2)
                ->column(Text::make('Name'))->searchable(['name'])->perPageOptions([2]),
        ]));
    $box = fn ($id) => 'input[aria-label="Select row '.$id.'"]';
    visit("/{$frontend}/picker-test")
        ->assertChecked($box(1))->assertNotChecked($box(2))->uncheck($box(1))
        ->click('Next')->assertChecked($box(3))
        ->click('Previous')->assertNotChecked($box(1))
        ->fill('input[type="search"]', 'Cy')->assertSee('Cy')->assertNotChecked($box(3))
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('allows selecting other pages when the visible rows are ineligible and disables selection for empty results', function (string $frontend, string $pagination) {
    $trigger = 'thead button[aria-label^="Row selection."]';
    $state = $trigger.' .selection-checkbox';
    $selectAll = '[role="dialog"] button:text-is("Select all")';
    $selectVisible = '[role="dialog"] button:text-is("Select visible")';

    $page = visit("/{$frontend}/users/eloquent?limit=2&pagination={$pagination}")
        ->assertDisabled($trigger)
        ->assertAttribute($state, 'data-state', 'unchecked');

    User::factory()->create(['name' => 'Ben', 'active' => false]);
    User::factory()->create(['name' => 'Cy', 'active' => false]);
    $ada = User::factory()->create(['name' => 'Ada', 'active' => true]);

    $page->click('Reload users')
        ->assertPresent('td:text-is("Ben")')
        ->click($trigger)
        ->assertDisabled($selectVisible)
        ->assertEnabled($selectAll)
        ->click($selectAll)
        ->assertAttribute($state, 'data-state', 'checked')
        ->click('Next')
        ->assertChecked('input[aria-label="Select row '.$ada->id.'"]')
        ->fill('input[type="search"]', 'No matching user')
        ->assertSee('No matching records.')
        ->assertDisabled($trigger)
        ->assertAttribute($state, 'data-state', 'unchecked')
        ->assertNoJavaScriptErrors();
})->with('frontends')->with(['page', 'cursor']);
