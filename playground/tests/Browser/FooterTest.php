<?php

use App\Models\User;

it('keeps the project total aligned with its column as readers page and search', function (string $frontend) {
    foreach ([['Ada One', 2], ['Grace', 8], ['Ada Two', 3]] as [$name, $projects]) {
        User::factory()->create(['name' => $name, 'projects' => $projects]);
    }

    $total = 'document.querySelector("tfoot td:nth-child(5)")?.textContent.trim()';
    visit("/{$frontend}/users?limit=2")
        ->assertSee('Total projects')
        ->assertCount('#directory tfoot tr > td', 9)
        ->assertScript($total, '13')
        ->click('#directory button:text-is("Next")')
        ->assertSeeIn('#directory', 'Page 2 of 2')
        ->assertScript($total, '13')
        ->fill('#directory input[type="search"]', 'Ada')
        ->assertSeeIn('#directory', 'Page 1 of 1')
        ->assertScript($total, '5')
        ->fill('#directory input[type="search"]', 'Missing')
        ->assertSeeIn('#directory', 'No matching records.')
        ->assertMissing('#directory tfoot')
        ->assertNoJavaScriptErrors();
})->with('frontends');
