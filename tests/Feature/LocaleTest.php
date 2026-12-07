<?php

use Best\Blueprint\Features\FeatureDisabled;
use Best\Blueprint\Settings\SettingAdmin;
use Best\Blueprint\Tests\Fixtures\LocaleSettings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config()->set('blueprint.locales', ['en', 'ar']);
    Route::middleware('web')->get('/hello', fn () => app()->getLocale());
    Route::middleware('api')->get('/api/hello', fn () => ['locale' => app()->getLocale()]);
    Route::middleware('api')->get('/api/blocked', fn () => throw FeatureDisabled::key('orders'));
});

it('uses the Accept-Language header for api requests', function (string $header, string $locale) {
    $this->getJson('/api/hello', ['Accept-Language' => $header])->assertJsonPath('locale', $locale);
})->with([
    ['ar', 'ar'],
    ['fr-FR,ar;q=0.8,en;q=0.5', 'ar'],
    ['ar-EG', 'ar'],
    ['fr', 'en'],
    ['fr, ar;q=0', 'en'],
    ['ar;q=0.0, en', 'en'],
]);

it('keeps the visitor choice for json calls made from web pages', function () {
    // axios / fetch from a page send Accept: application/json and the browser's Accept-Language.
    $this->withSession(['locale' => 'ar'])
        ->getJson('/hello', ['Accept-Language' => 'en'])
        ->assertSee('ar');
});

it('uses Accept-Language for json calls when the visitor has not chosen', function () {
    $this->getJson('/hello', ['Accept-Language' => 'ar'])->assertSee('ar');
});

it('uses the visitor choice on web pages', function () {
    $this->withSession(['locale' => 'ar'])->get('/hello')->assertSee('ar');
    $this->withSession(['locale' => 'fr'])->get('/hello')->assertSee('en');
});

it('switches language with the locale route', function () {
    $this->from('/hello')->get('/locale/ar')->assertRedirect('/hello')->assertSessionHas('locale', 'ar');
    $this->get('/locale/fr')->assertNotFound();
});

it('never redirects to another host after switching language', function () {
    $this->get('/locale/ar', ['Referer' => 'https://evil.example/phish'])->assertRedirect('/');
    $this->get('/locale/ar', ['Referer' => '//evil.example/phish'])->assertRedirect('/');
});

it('falls back to the app language setting', function () {
    require_once __DIR__.'/../Fixtures/LocaleSettings.php';
    config()->set('blueprint.profile', 'saas');
    config()->set('blueprint.settings', LocaleSettings::class);
    useTestFlags();
    config()->set('blueprint.settings', LocaleSettings::class);
    createFlagTables();
    app(SettingAdmin::class)->set('app.language', 'ar');
    app()->forgetScopedInstances();

    $this->get('/hello')->assertSee('ar');
    $this->withSession(['locale' => 'en'])->get('/hello')->assertSee('en');
});

it('ignores languages that are not configured', function () {
    config()->set('blueprint.locales', ['en']);

    $this->getJson('/api/hello', ['Accept-Language' => 'ar'])->assertJsonPath('locale', 'en');
});

it('ships arabic for the package strings', function () {
    app()->setLocale('ar');

    expect(__('Edit'))->toBe('تعديل')
        ->and(__(':item created.', ['item' => 'X']))->toBe('تم إنشاء X.');

    $this->getJson('/api/blocked', ['Accept-Language' => 'ar'])->assertForbidden()->assertJsonPath('message', 'هذه الميزة غير مفعّلة.');
});

it('translates laravel authorization messages', function () {
    Route::middleware('api')->get('/api/denied', fn () => Gate::authorize('nobody'));

    $this->getJson('/api/denied', ['Accept-Language' => 'ar'])->assertForbidden()->assertJsonPath('message', 'هذا الإجراء غير مصرح به.');
    $this->getJson('/api/denied', ['Accept-Language' => 'en'])->assertForbidden()->assertJsonPath('message', 'This action is unauthorized.');
});
