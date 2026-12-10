<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Merq\DataTable\Action;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Table;

it('saves a personal layout and confirms a filtered bulk action across pages', function (string $frontend) {
    $members = collect(['Member One', 'Member Two', 'Member Three'])->map(fn ($name) =>
        User::factory()->create(['name' => $name, 'active' => true, 'team' => 'Design']));
    $url = "/{$frontend}/users/eloquent?search=Member&limit=2";

    $page = visit($url)
        ->assertMissing('nav a[href="/login"]')
        ->assertPresent('#directory tbody a:text-is("Open detail")')
        ->assertPresent('#directory tbody tr:first-child a[href$="/members/'.$members[0]->id.'"]');
    $settings = 'button:text-is("Table settings")';
    $dialog = '[role="dialog"]';
    $tableTop = $page->script('document.querySelector("#directory table").getBoundingClientRect().top');
    $page->keys($settings, 'Enter')
        ->assertPresent($dialog.' input[type="checkbox"]')
        ->assertScript('document.querySelector("#directory table").getBoundingClientRect().top', $tableTop)
        ->keys($dialog.' label:has-text("Email") input', 'Escape')
        ->assertMissing($dialog)
        ->assertScript('document.activeElement.textContent.trim()', 'Table settings')
        ->click($settings)
        ->uncheck('label:has-text("Email") input[type="checkbox"]')
        ->click('#directory h2:text-is("Users")')->assertMissing($dialog)
        ->drag('[aria-label="Move Team"]', '[aria-label="Move Name"]')
        ->assertPresent('#directory thead th:nth-child(2):has-text("Team")')
        ->assertMissing('input[aria-label="Team width"]')
        ->drag('[aria-label="Resize Team"]', '[aria-label="Resize Projects"]')
        ->assertScript('Number(document.querySelector(\'[aria-label="Resize Team"]\').getAttribute("aria-valuenow")) > 150')
        ->assertPresent('#directory thead th:has-text("Email")')
        ->assertQueryStringMissing('sort_by')
        ->click($settings)->assertNotChecked('label:has-text("Email") input[type="checkbox"]')
        ->click('Save layout')->assertMissing($dialog)
        ->assertMissing('#directory thead th:has-text("Email")')
        ->assertPresent('#directory thead th:nth-child(2):has-text("Team")')
        ->assertScript('document.querySelector("tbody tr td:nth-child(2)").textContent.trim()', $members[0]->team)
        ->assertPresent('#directory tfoot td:nth-child(3):text-is("Total projects")');

    $width = $page->script('Number(document.querySelector(\'[aria-label="Resize Team"]\').getAttribute("aria-valuenow"))');
    $page->refresh()->assertMissing('#directory thead th:has-text("Email")')
        ->assertPresent('#directory thead th:nth-child(2):has-text("Team")')
        ->assertScript('Math.round(document.querySelector("thead th:nth-child(2)").getBoundingClientRect().width)', $width)
        ->click('#directory thead button[aria-label^="Row selection"]')->click('Select all')
        ->uncheck('#directory input[aria-label="Select row '.$members[1]->id.'"]')
        ->click('Deactivate selected')->click('Cancel')
        ->assertMissing('button:text-is("Confirm")')
        ->click('Deactivate selected')->click('Confirm')
        ->assertMissing('button:text-is("Deactivate selected")')
        ->assertQueryStringHas('search', 'Member')
        ->assertPresent('section[aria-label="Inactive users"] td:text-is("Member One")')
        ->assertMissing('section[aria-label="Active users"] td:text-is("Member One")');
    expect($members->map(fn ($user) => $user->fresh()->active)->all())->toBe([false, true, false]);

    $page->click($settings)->click('Restore full layout')->assertMissing($dialog)
        ->assertPresent('#directory thead th:has-text("Email")')
        ->assertPresent('#directory thead th:nth-child(2):has-text("Name")')->assertNoJavaScriptErrors();
})->with('frontends');

it('dispatches an application event from a row without selection', function (string $frontend) {
    Route::middleware('web')->get('/{frontend}/row-event', fn (string $frontend) =>
        Inertia::render($frontend === 'vue-reka' ? 'Reka/Users' : 'Users', [
            'source' => 'collection',
            'users' => Table::make(['member' => ['name' => 'Ada']])
                ->addColumn(Text::make('Name'))
                ->mapResource(fn ($row) => $row['name'])
                ->addAction(Action::event('inspect', 'Inspect user', 'directory:inspect')),
        ]));
    $page = visit("/{$frontend}/row-event")->assertMissing('#directory tbody input[type=checkbox]');
    $page->script('document.addEventListener("directory:inspect", event => { window.inspected = event.detail.row.resource })');
    $page->click('Inspect user')->assertScript('window.inspected', 'Ada')->assertNoJavaScriptErrors();
})->with('frontends');
