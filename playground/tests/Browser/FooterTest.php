<?php

use App\Models\User;

it('keeps the project total aligned with its column as readers page and search', function (string $frontend) {
    foreach ([['Ada One', 2], ['Grace', 8], ['Ada Two', 3]] as [$name, $projects]) {
        User::factory()->create(['name' => $name, 'projects' => $projects]);
    }

    $total = 'document.querySelector("tfoot td:nth-child(4)")?.textContent.trim()';
    visit("/{$frontend}/users?limit=2")
        ->assertSee('Total projects')
        ->assertCount('tfoot tr > td', 7)
        ->assertScript($total, '13')
        ->click('Next')
        ->assertSee('Page 2 of 2')
        ->assertScript($total, '13')
        ->fill('input[type="search"]', 'Ada')
        ->assertSee('Page 1 of 1')
        ->assertScript($total, '5')
        ->fill('input[type="search"]', 'Missing')
        ->assertSee('No matching records.')
        ->assertMissing('tfoot')
        ->assertNoJavaScriptErrors();
})->with('frontends');
