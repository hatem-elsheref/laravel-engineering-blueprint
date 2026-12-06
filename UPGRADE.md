# Upgrade guide

## General steps (any version)

1. `composer update best/laravel-engineering-blueprint`
2. Read the section for your target version below.
3. If you published stubs (`stubs/blueprint/`), compare them with the new package stubs: `php artisan vendor:publish --tag=blueprint-stubs --force` overwrites them (back up your edits first). The generators refuse stale stubs with a clear message rather than generating broken code.
4. `php artisan optimize:clear`, then run your test suite.

Already generated code is never changed by an upgrade; only new `make:*` output follows the new rules.

## Unreleased (after 1.0.0): security fixes

| Area | What changed | What to do |
|---|---|---|
| Nested CRUD (`make:nested-crud`, `--nested-under`) | Generated code took the parent id from the request body and crashed (500) on `show`/`update`/`destroy`. New output binds the parent in every action, merges the parent key from the route in the Store/Update requests, and returns 404 for a child of another parent. | **Fix existing nested CRUDs.** Either delete and re-generate them, or by hand: (1) add `Order $order, ` as the first parameter of every controller action; (2) add `abort_unless($orderLine->order()->is($order), 404);` to `show`, `update` and `destroy`; (3) add `prepareForValidation()` merging `order_id` from `$this->route('order')` to both requests. See `docs/NESTED-RESOURCES.md`. |
| Published `request.stub`, `controller.stub`, `controller-api-envelope.stub` | Gained `{{ prepareForValidation }}`, `{{ parentParameter }}`, `{{ nestedGuard }}`. | Re-publish or add them; `--nested-under` refuses a stub without them. Non-nested CRUD works with older published stubs. |
| Idempotency middleware | The storage key now includes the HTTP method and path. | Nothing; keys stored before the deploy stop matching, so a retry in flight during the deploy runs once more. Keep the DB unique constraint for money/stock. |
| Schema DSL | Names and identifiers are validated; `onDelete` must be `restrict`, `cascade`, `set null` or `no action`; composite `primaryKey` is refused by `make:crud`. | Fix schemas the command now rejects (the message names the field). Replace composite keys with `id` + `unique: [[…]]`. |
| `feature` middleware | Without a key it throws. | Use `feature:<key>`. |
| `bin/leb-install` | Needs a Laravel project (`artisan`) unless `--force`. | Pass `--force` for non-Laravel targets. |
| tenant-saas sessions | A session from another tenant (or the central app) is emptied and given a new id instead of answering 403. | Nothing. |
| Request language | The visitor's choice in the session now wins over `Accept-Language` for JSON calls too. | Nothing; stateless API clients (no session) still use `Accept-Language`. |

## Permissions (after 1.0.0)

Optional; nothing changes unless you use `--permissions`. If you published stubs (`stubs/blueprint/`) and want `make:crud --permissions` or `--owned`, re-publish them or copy the new stubs (`policy-permissions.stub`, `policy-owned.stub`, `query-owned.stub`, `crud-create-action-owned.stub`, `request-update-owned.stub`, `permissions-definitions.stub`; `model.stub` and the test stubs gained placeholders). The generators refuse a published stub that lacks a required marker (for example `Gate::inspect(` in the owned update request) rather than generate code that leaks records.

## 0.x → 1.0

Most 0.x apps upgrade without changes. Check these points:

| Area | What changed | What to do |
|---|---|---|
| API route names | `make:crud` names API routes `api.<uri>.*` (web pages keep `<uri>.*`). Older API routes are named `<uri>.*`. | Nothing for existing routes. Before adding web pages (`make:crud … --web`) for an entity whose API route is unnamed, add `->names('api.<uri>')` to that route (the command tells you if a name is taken). |
| Published `route.stub` | Must keep `->names('api.{{ uri }}')`. | Re-publish or add it. |
| `config/blueprint.php` | New keys `layout`, `locales`, `rtl_locales`, `features`/`settings` default `null` (derived from `shared_path`), `tenant_seeder`, `tenant_domain`. | Missing keys fall back to the package defaults at runtime. To get them in your file, copy them from the package config, or re-run `php artisan engineering:install --force` (keeps your profile; the old file is backed up to `config/blueprint.php.bak`). |
| Array fields | New rules: at most 100 elements, each a string up to 255 characters. | Generated requests from 0.x keep their rules; tighten them by hand if you want the same protection. |
| tenant-saas sessions | Web sessions are tied to the tenant (or central app) where they started; reused elsewhere they are emptied and replaced by a new session (until the unreleased fix: 403). | Users signed in on one tenant must sign in again on another — intended. |
| tenant-saas cache | Tenant cache needs a store with tags. | Use `CACHE_STORE=redis` (or memcached) in tenant-saas apps. |
| Settings `app.language` | The generated definition now defaults to `config('app.locale')`. | Optional: change `'default' => 'en'` in `app/Shared/Settings/Settings.php`. |
| Languages | Generated pages use `__()`. | Add `'locales' => ['en', 'ar']` to `config/blueprint.php` for more languages; translate `lang/<locale>.json`. |
