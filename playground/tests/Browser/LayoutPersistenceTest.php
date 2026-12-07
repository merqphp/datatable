<?php

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Contracts\LayoutStore;
use Merq\DataTable\Table;

it('previews a touch resize and saves the width on release', function (string $frontend) {
    $handle = '[aria-label="Resize Name"]';
    $page = visit("/{$frontend}/users/eloquent");
    $page->script(<<<'JS'
        const handle = document.querySelector('[aria-label="Resize Name"]')
        const startX = handle.getBoundingClientRect().right
        const touch = (clientX) => new Touch({ identifier: 1, target: handle, clientX })
        handle.dispatchEvent(new TouchEvent('touchstart', { bubbles: true, touches: [touch(startX)] }))
        document.dispatchEvent(new TouchEvent('touchmove', { cancelable: true, touches: [touch(startX + 60)] }))
        JS);
    $page->assertAttribute($handle, 'aria-valuenow', '210')
        ->assertScript('Math.round(document.querySelector(\'[aria-label="Resize Name"]\').closest("th").getBoundingClientRect().width)', 210);
    $page->script("document.dispatchEvent(new TouchEvent('touchend', { cancelable: true }))");
    $page->refresh()->assertAttribute($handle, 'aria-valuenow', '210')->assertQueryStringMissing('sort_by');
})->with('frontends');

it('shares a browser layout across adapters while isolating accounts and retaining conditional columns', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $this->actingAs($first);
    $page = visit('/react/users/eloquent?verification=verified');
    $page->keys('[aria-label="Resize Verified on"]', 'ArrowRight')->click('Table settings')
        ->uncheck('label:has-text("Email") input[type="checkbox"]')->click('Save layout')
        ->assertMissing('#directory thead th:has-text("Email")')
        ->navigate('/vue/users/eloquent')->assertMissing('#directory thead th:has-text("Email")')
        ->keys('[aria-label="Move Team"]', 'Home')
        ->keys('[aria-label="Resize Team"]', 'ArrowLeft')
        ->navigate('/vue-reka/users/eloquent?verification=verified')
        ->assertPresent('#directory th:nth-child(2):has-text("Team")')
        ->assertAttribute('[aria-label="Resize Verified on"]', 'aria-valuenow', '160')
        ->assertAttribute('[aria-label="Resize Team"]', 'aria-valuenow', '140');
    $this->actingAs($second);
    $page->refresh()->assertPresent('#directory thead th:has-text("Email")')
        ->assertAttribute('[aria-label="Resize Team"]', 'aria-valuenow', '150');
    $this->actingAs($first);
    $page->refresh()->assertMissing('#directory thead th:has-text("Email")')->click('Table settings')
        ->check('label:has-text("Email") input[type="checkbox"]')->click('Save layout')
        ->assertPresent('#directory th:nth-child(3):has-text("Email")')
        ->click('Table settings')->click('Restore full layout')->assertPresent('#directory th:nth-child(2):has-text("Name")')
        ->assertPresent('#directory thead th:has-text("Email")')->refresh()
        ->assertPresent('#directory thead th:has-text("Email")')->assertNoJavaScriptErrors();
});

it('loads and saves through an application-provided store when explicitly configured', function (string $frontend) {
    $this->actingAs(User::factory()->create());
    $store = new class implements LayoutStore
    {
        public function load(Authenticatable $user, string $key): array
        {
            return session()->get($user->getAuthIdentifier().'.'.$key, []);
        }

        public function save(Authenticatable $user, string $key, array $layout): void
        {
            session()->put($user->getAuthIdentifier().'.'.$key, $layout);
        }

        public function forget(Authenticatable $user, string $key): void
        {
            session()->forget($user->getAuthIdentifier().'.'.$key);
        }
    };
    app()->instance(LayoutStore::class, $store);
    Route::middleware('web')->match(['get', 'put'], '/{frontend}/stored-layout', function (Request $request, string $frontend) {
        $table = Table::make([['name' => 'Ada', 'team' => 'Design']])
            ->rememberLayout('directory', store: LayoutStore::class)
            ->withColumns([Text::make('Name')->name('name'), Text::make('Team')->name('team')]);
        if ($request->isMethod('put')) {
            $table->saveLayout($request);

            return redirect()->to($request->fullUrl(), 303);
        }

        return Inertia::render($frontend === 'vue-reka' ? 'Reka/Users' : 'Users', ['users' => $table, 'source' => 'collection']);
    });

    visit("/{$frontend}/stored-layout")->keys('[aria-label="Resize Team"]', 'ArrowRight')
        ->assertAttribute('[aria-label="Resize Team"]', 'aria-valuenow', '160')->refresh()
        ->assertAttribute('[aria-label="Resize Team"]', 'aria-valuenow', '160')
        ->keys('[aria-label="Move Name"]', 'ArrowRight')
        ->assertPresent('#directory th:first-child:has-text("Team")')
        ->assertScript('document.activeElement.getAttribute("aria-label")', 'Move Name')
        ->refresh()->assertPresent('#directory th:first-child:has-text("Team")')->click('Table settings')
        ->uncheck('label:has-text("Name") input[type="checkbox"]')->click('Save layout')
        ->assertMissing('#directory thead th:has-text("Name")')->refresh()
        ->assertMissing('#directory thead th:has-text("Name")')->click('Table settings')->click('Restore widths')
        ->assertAttribute('[aria-label="Resize Team"]', 'aria-valuenow', '150')->refresh()
        ->assertMissing('#directory thead th:has-text("Name")')->click('Table settings')->click('Restore full layout')
        ->assertPresent('#directory thead th:has-text("Name")')->assertNoJavaScriptErrors();
})->with('frontends');

it('shares available space up to column limits and restores only manual widths', function (string $frontend) {
    Route::middleware('web')->get('/{frontend}/column-widths', function (Request $request, string $frontend) {
        $table = Table::make([['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.test']])->withColumns([
            Text::make('ID')->fixedWidth(80),
            Text::make('Name')->grow()->minWidth(120)->maxWidth(200),
            Text::make('Email')->grow()->minWidth(120),
        ]);
        if (! $request->boolean('anonymous')) {
            $table->rememberLayout('widths');
        }

        return Inertia::render($frontend === 'vue-reka' ? 'Reka/Users' : 'Users', ['users' => $table, 'source' => 'collection']);
    });

    $url = "/{$frontend}/column-widths";
    $container = 'document.querySelector("#directory table").parentElement';
    $emailWidth = 'Math.round(document.querySelector("#directory thead th:last-child").getBoundingClientRect().width)';
    $page = visit($url)->assertMissing('[aria-label="Resize ID"]');
    $page->script($container.'.style.width = "400px"');
    $page->assertAttribute('[aria-label="Resize Name"]', 'aria-valuenow', '160')
        ->assertScript($emailWidth, 160);
    $page->script($container.'.style.width = "600px"');
    $page->assertAttribute('[aria-label="Resize Name"]', 'aria-valuenow', '200')
        ->assertScript($emailWidth, 320)
        ->keys('[aria-label="Resize Email"]', 'ArrowLeft')->assertScript($emailWidth, 310)
        ->click('Table settings')->uncheck('label:has-text("Name") input')->click('Save layout')
        ->assertMissing('#directory thead th:has-text("Name")')->assertScript($emailWidth, 310)
        ->click('Table settings')->click('Restore widths')
        ->assertMissing('#directory thead th:has-text("Name")')->assertScript($emailWidth, 520);

    $page->navigate($url.'?anonymous=1')->assertMissing('[aria-label="Resize Email"]');
    $page->script($container.'.style.width = "600px"');
    $page->assertScript($emailWidth, 320);
    $page->script($container.'.style.width = "250px"');
    $page->assertScript($emailWidth, 120)
        ->assertScript($container.'.scrollWidth > '.$container.'.clientWidth')->assertNoJavaScriptErrors();
})->with('frontends');
