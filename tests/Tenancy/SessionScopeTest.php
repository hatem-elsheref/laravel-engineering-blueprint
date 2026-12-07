<?php

use Best\Blueprint\Http\Middleware\ScopeSessionToDomain;
use Best\Blueprint\Tenancy\TenantSetup;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;

beforeEach(function () {
    foreach (['a', 'b'] as $id) {
        app(TenantSetup::class)->run($id, "{$id}.localhost", "tenant_{$id}");
    }
});

function requestWithSession(array $data = []): Request
{
    $session = new Store('test', new ArraySessionHandler(10));
    $session->put($data);
    $request = Request::create('/');
    $request->setLaravelSession($session);

    return $request;
}

function runScope(Request $request): string
{
    return (new ScopeSessionToDomain)->handle($request, fn () => response('ok'))->getContent();
}

it('stamps sessions with their tenant and replaces them elsewhere', function () {
    $request = requestWithSession(['secret' => 'from a']);
    tenancy()->initialize(tenancy()->find('a'));
    expect(runScope($request))->toBe('ok')->and($request->session()->get('_tenant_id'))->toBe('a');
    $oldId = $request->session()->getId();

    // On tenant b the session from tenant a is emptied and replaced, never read.
    tenancy()->initialize(tenancy()->find('b'));
    expect(runScope($request))->toBe('ok')
        ->and($request->session()->get('secret'))->toBeNull()
        ->and($request->session()->get('_tenant_id'))->toBe('b')
        ->and($request->session()->getId())->not->toBe($oldId);
});

it('replaces tenant sessions on central routes', function () {
    tenancy()->end();
    $request = requestWithSession(['_tenant_id' => 'a', 'login_web_x' => 1]);

    expect(runScope($request))->toBe('ok')
        ->and($request->session()->get('login_web_x'))->toBeNull()
        ->and($request->session()->get('_tenant_id'))->toBe('__central__');
});

it('replaces central sessions on tenant routes', function () {
    tenancy()->end();
    $request = requestWithSession();
    expect(runScope($request))->toBe('ok')->and($request->session()->get('_tenant_id'))->toBe('__central__');
    $request->session()->put('login_web_x', 1);

    tenancy()->initialize(tenancy()->find('a'));
    expect(runScope($request))->toBe('ok')
        ->and($request->session()->get('login_web_x'))->toBeNull()
        ->and($request->session()->get('_tenant_id'))->toBe('a');
});

it('ignores requests without a session', function () {
    expect(runScope(Request::create('/api/x')))->toBe('ok');
});

it('runs on every web route', function () {
    expect(app('router')->getMiddlewareGroups()['web'])->toContain(ScopeSessionToDomain::class);
});
