<?php

use Best\Blueprint\Http\Idempotency\IdempotencyKey;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route;

it('builds the same storage key for the same client key regardless of body', function (): void {
    $requestA = Request::create('/pay', 'POST', [], [], [], [], '{"amount":1}');
    $requestB = Request::create('/pay', 'POST', [], [], [], [], '{"amount":2}');

    expect(IdempotencyKey::storageKey($requestA, 'key-1'))
        ->toBe(IdempotencyKey::storageKey($requestB, 'key-1'));
});

it('scopes the storage key to the path and the method, not only the route name', function (): void {
    $route = fn (Request $request) => tap($request)->setRouteResolver(
        fn () => (new Route(['POST', 'PUT', 'PATCH'], 'orders/{order}/cancel', []))->name('orders.cancel')->bind($request),
    );

    $one = $route(Request::create('/orders/1/cancel', 'POST'));
    $two = $route(Request::create('/orders/2/cancel', 'POST'));
    $put = $route(Request::create('/orders/1/cancel', 'PUT'));

    expect(IdempotencyKey::storageKey($one, 'k'))
        ->not->toBe(IdempotencyKey::storageKey($two, 'k'))
        ->not->toBe(IdempotencyKey::storageKey($put, 'k'));
});

it('changes the storage key when the client idempotency key changes', function (): void {
    $request = Request::create('/pay', 'POST', content: '{"amount":1}');

    expect(IdempotencyKey::storageKey($request, 'a'))
        ->not->toBe(IdempotencyKey::storageKey($request, 'b'));
});

it('changes the fingerprint when the body changes', function (): void {
    $requestA = Request::create('/pay', 'POST', content: '{"amount":1}');
    $requestB = Request::create('/pay', 'POST', content: '{"amount":2}');

    expect(IdempotencyKey::requestFingerprint($requestA))
        ->not->toBe(IdempotencyKey::requestFingerprint($requestB));
});

it('includes query parameters in the fingerprint', function (): void {
    $withA = Request::create('/pay?ref=a', 'POST', content: '{}');
    $withB = Request::create('/pay?ref=b', 'POST', content: '{}');

    expect(IdempotencyKey::requestFingerprint($withA))
        ->not->toBe(IdempotencyKey::requestFingerprint($withB));
});

it('ignores query parameter order in the fingerprint', function (): void {
    $one = Request::create('/pay?a=1&b=2', 'POST', content: '{}');
    $two = Request::create('/pay?b=2&a=1', 'POST', content: '{}');

    expect(IdempotencyKey::requestFingerprint($one))
        ->toBe(IdempotencyKey::requestFingerprint($two));
});

it('scopes guests by address so two guests never share a storage key', function (): void {
    $guestA = Request::create('/pay', 'POST', [], [], [], ['REMOTE_ADDR' => '10.0.0.1'], '{}');
    $guestB = Request::create('/pay', 'POST', [], [], [], ['REMOTE_ADDR' => '10.0.0.2'], '{}');
    $guestAAgain = Request::create('/pay', 'POST', [], [], [], ['REMOTE_ADDR' => '10.0.0.1'], '{}');

    expect(IdempotencyKey::storageKey($guestA, 'same-key'))
        ->not->toBe(IdempotencyKey::storageKey($guestB, 'same-key'))
        ->and(IdempotencyKey::storageKey($guestA, 'same-key'))
        ->toBe(IdempotencyKey::storageKey($guestAAgain, 'same-key'));
});

it('keeps the fingerprint of a request with a raw body unchanged', function (): void {
    $request = Request::create('/pay', 'POST', content: '{"a":1}');

    expect(IdempotencyKey::requestFingerprint($request))
        ->toBe(hash('sha256', hash('sha256', '{"a":1}').'|'.hash('sha256', '')));
});

it('changes the fingerprint when multipart form fields change', function (): void {
    $one = Request::create('/upload', 'POST', ['title' => 'a']);
    $two = Request::create('/upload', 'POST', ['title' => 'b']);

    expect(IdempotencyKey::requestFingerprint($one))
        ->not->toBe(IdempotencyKey::requestFingerprint($two));
});

it('changes the fingerprint when an uploaded file changes', function (): void {
    $one = Request::create('/upload', 'POST', ['title' => 'a'], [], ['doc' => UploadedFile::fake()->createWithContent('doc.txt', 'one')]);
    $two = Request::create('/upload', 'POST', ['title' => 'a'], [], ['doc' => UploadedFile::fake()->createWithContent('doc.txt', 'two')]);
    $oneAgain = Request::create('/upload', 'POST', ['title' => 'a'], [], ['doc' => UploadedFile::fake()->createWithContent('doc.txt', 'one')]);

    expect(IdempotencyKey::requestFingerprint($one))
        ->not->toBe(IdempotencyKey::requestFingerprint($two))
        ->and(IdempotencyKey::requestFingerprint($one))
        ->toBe(IdempotencyKey::requestFingerprint($oneAgain));
});
