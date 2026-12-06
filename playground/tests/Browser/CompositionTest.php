<?php

it('composes custom elements while preserving content, attributes, events and refs', function (string $frontend) {
    $page = visit("/{$frontend}/composition")
        ->assertSee('Name')
        ->assertSee('Ada Lovelace')
        ->assertCount('thead > tr > th[data-composed="heading"]', 1)
        ->assertCount('tbody > tr[data-composed="row"] > td[data-composed="cell"]', 1)
        ->assertAttribute('[data-composed="heading"]', 'scope', 'col')
        ->assertAttributeContains('[data-composed="cell"]', 'class', 'px-4')
        ->assertAttributeContains('[data-composed="cell"]', 'class', 'font-medium')
        ->assertAttributeMissing('[data-composed="cell"]', 'cell')
        ->assertAttributeMissing('tr[data-composed="row"]', 'row')
        ->assertPresent('td > strong')
        ->click('Ada Lovelace')
        ->assertSee('Parent clicks: 1; child clicks: 1')
        ->click('Focus cell')
        ->assertSee('Refs point to cell')
        ->assertNoJavaScriptErrors();

    expect($page->script('document.activeElement.dataset.composed'))->toBe('cell');
})->with('frontends');

it('connects custom search and clear elements to their table', function (string $frontend) {
    $page = visit("/{$frontend}/composition?search=Ada&status=active")
        ->assertValue('[data-composed="search"]', 'Ada')
        ->assertAttribute('[data-composed="clear"]', 'type', 'button');

    $page->click('[data-composed="clear"]')
        ->assertMissing('[data-composed="clear"]')
        ->assertQueryStringMissing('status')
        ->assertValue('[data-composed="search"]', 'Ada');

    $page->fill('[data-composed="search"]', 'Grace')
        ->assertQueryStringHas('search', 'Grace')
        ->assertMissing('tbody tr');

    $page->back()
        ->assertValue('[data-composed="search"]', 'Ada')
        ->assertSee('Ada Lovelace')
        ->assertNoJavaScriptErrors();
})->with('frontends');

it('controls selection from the parent through a custom checkbox', function (string $frontend) {
    $box = '[data-composed="selection"]';
    visit("/{$frontend}/composition")
        ->assertChecked($box)
        ->uncheck($box)
        ->assertNotChecked($box)
        ->check($box)
        ->assertChecked($box)
        ->fill('[data-composed="search"]', 'Missing')
        ->assertMissing('tbody tr')
        ->assertNotChecked($box)
        ->assertNoJavaScriptErrors();
})->with('frontends');
