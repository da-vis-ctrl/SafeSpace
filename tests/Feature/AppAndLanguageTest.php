<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---- Installable app ----

it('serves a web app manifest with the icons', function () {
    $response = $this->get(route('pwa.manifest'))->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('application/manifest+json');
    $manifest = $response->json();
    expect($manifest['display'])->toBe('standalone')
        ->and($manifest['start_url'])->toStartWith('/dashboard')
        ->and(collect($manifest['icons'])->pluck('sizes'))->toContain('192x192', '512x512');

    foreach ($manifest['icons'] as $icon) {
        expect(file_exists(public_path(parse_url($icon['src'], PHP_URL_PATH))))->toBeTrue();
    }
});

it('links the manifest and registers the service worker on every page', function () {
    $this->get('/')
        ->assertSee(route('pwa.manifest'), false)
        ->assertSee("serviceWorker.register", false);
});

it('has a service worker that never stores pages', function () {
    $sw = file_get_contents(public_path('sw.js'));

    // Pages always come from the network; only the offline notice is a fallback.
    expect($sw)->toContain("request.mode === 'navigate'")
        ->and($sw)->toContain("fetch(request).catch(() => caches.match('/offline.html'))")
        ->and($sw)->not->toContain('cache.put');   // nothing is added to the cache while browsing

    // Everything it stores exists and is public and static.
    preg_match_all("#'(/[^']+)'#", substr($sw, 0, strpos($sw, '];')), $m);
    foreach ($m[1] as $path) {
        expect($path)->toMatch('#^/(offline\.html|safety-kit\.html|icons/|fonts/)#');
        expect(file_exists(public_path(ltrim($path, '/'))))->toBeTrue();
    }
});

it('has an offline notice with a quick exit and no invented phone numbers', function () {
    $html = file_get_contents(public_path('offline.html'));

    expect($html)->toContain('Quick exit')
        ->and($html)->not->toMatch('/\b0\d{9}\b|\+254|\b1190\b|\b999\b/');
});

it('tells the browser not to keep pages seen while logged in', function () {
    $student = User::factory()->create();

    $cache = $this->actingAs($student)->get('/dashboard')->headers->get('Cache-Control');

    expect($cache)->toContain('no-store');
});

// ---- Kiswahili ----

it('lets a visitor switch the language for this visit', function () {
    $this->from('/')->get(route('language.switch', 'sw'))->assertRedirect('/');

    $this->get('/')
        ->assertSee('lang="sw"', false)
        ->assertSee('Hauko peke yako')
        ->assertSee('Tafsiri ya Kiswahili ni mpya');
});

it('refuses unknown languages', function () {
    $this->get('/language/fr')->assertNotFound();
});

it('never redirects a language switch to another website', function () {
    $this->from('https://evil.example/phish')->get(route('language.switch', 'sw'))
        ->assertRedirect(route('home'));
});

it('sends logged-in students to Settings to change their saved language', function () {
    $student = User::factory()->create();

    $this->actingAs($student)->get(route('language.switch', 'sw'))
        ->assertRedirect(route('settings.appearance.edit'));

    expect($student->fresh()->locale)->not->toBe('sw');
});

it('shows a logged-in student the dashboard in the language they saved', function () {
    $student = User::factory()->create();
    $student->forceFill(['locale' => 'sw'])->save();

    $this->actingAs($student)->get('/dashboard')
        ->assertSee('Mahali pako')
        ->assertSee('Vyumba');
});

it('has a Kiswahili translation for every interface string marked for translation', function () {
    $sw = json_decode(file_get_contents(lang_path('sw.json')), true);
    expect($sw)->toBeArray();

    $files = collect(\Illuminate\Support\Facades\File::allFiles(resource_path('views')))
        ->merge(\Illuminate\Support\Facades\File::allFiles(app_path()));

    $missing = [];
    foreach ($files as $file) {
        preg_match_all("/__\('((?:[^'\\\\]|\\\\.)*)'[,)]/", $file->getContents(), $m);
        foreach ($m[1] as $key) {
            if (! array_key_exists(stripslashes($key), $sw)) {
                $missing[] = $key;
            }
        }
    }

    expect(array_unique($missing))->toBe([]);
});

// ---- Home page ----

it('welcomes visitors without promising total anonymity', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Join with an alias')
        ->assertSee(route('calm.index'), false)
        ->assertDontSee('completely anonymous')
        ->assertDontSee('100% anonymous');
});

it('shows a logged-in student a way back to their space from the home page', function () {
    $this->actingAs(User::factory()->create())->get('/')
        ->assertSee('Go to your space')
        ->assertDontSee('Join with an alias');
});
