<?php

use Best\Blueprint\Tenancy\TenantSetup;
use Best\Blueprint\Tests\Fixtures\AppLocaleSettings;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    require_once __DIR__.'/../Fixtures/AppLocaleSettings.php';
    useTestFlags();
    config()->set('blueprint.settings', AppLocaleSettings::class);
    File::ensureDirectoryExists(database_path('migrations/tenant'));
    File::copy(__DIR__.'/../../stubs/settings-migration.stub', database_path('migrations/tenant/2026_01_01_000200_create_settings_table.php'));
    app(TenantSetup::class)->run('a', 'a.localhost', 'tenant_a');

    config()->set('blueprint.locales', ['ar', 'en']);
    config()->set('app.locale', 'ar');
    app()->instance('blueprint.default_locale', 'ar');
    Route::middleware(['web', 'tenant'])->get('/which', fn () => app()->getLocale());
    Route::middleware(['web', 'tenant'])->get('/denied', fn () => abort(403));
});

afterEach(function () {
    File::deleteDirectory(database_path('migrations/tenant'));
});

it('uses the app default language on tenant pages', function () {
    $this->get('http://a.localhost/which')->assertSee('ar');
});

it('renders error pages in that language', function () {
    // Laravel's error views translate their text; their <html lang> is fixed (publish them for RTL).
    $this->get('http://a.localhost/denied')->assertForbidden()->assertSee('ممنوع');
});

it('switches language on a tenant domain in a fresh request', function () {
    $this->get('http://a.localhost/which')->assertOk();
    // A real request starts without tenancy; stancl keeps it running between test requests unless ended.
    tenancy()->end();

    $this->from('http://a.localhost/which')
        ->get('http://a.localhost/locale/en')
        ->assertRedirect('http://a.localhost/which')
        ->assertSessionHas('locale', 'en');
});

it('switches language on the central domain', function () {
    tenancy()->end();

    $this->from('http://localhost/home')->get('http://localhost/locale/en')->assertRedirect('http://localhost/home')->assertSessionHas('locale', 'en');
});

it('answers 404 for the language route on an unknown domain', function () {
    tenancy()->end();

    $this->get('http://nobody.localhost/locale/en')->assertNotFound();
});
