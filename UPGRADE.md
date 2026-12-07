# Upgrade guide

## General steps (any version)

1. `composer update best/laravel-engineering-blueprint`
2. Read the section for your target version below.
3. If you published stubs (`stubs/blueprint/`), compare them with the new package stubs: `php artisan vendor:publish --tag=blueprint-stubs --force` overwrites them (back up your edits first). The generators refuse stale stubs with a clear message rather than generating broken code.
4. `php artisan optimize:clear`, then run your test suite.

Already generated code is never changed by an upgrade; only new `make:*` output follows the new rules.

## Unreleased (after 1.0.0): AI code governance

`composer update` alone changes nothing at runtime. The package config default is `'strict' => false`, so strict models, the destructive-command guard and immutable dates stay off until you install governance.

1. Add the dev packages governance needs: `composer require --dev larastan/larastan:^3 pestphp/pest:^4`. The installer never runs Composer and refuses without them.
2. Re-run `php artisan engineering:install`. It keeps your profile, asks the governance questions, writes the guide, checks and hooks, and sets `'strict' => true` in `config/blueprint.php`. See [docs/GOVERNANCE.md](docs/GOVERNANCE.md).
3. Run `composer check`. Strict models now fail tests that lazy-load relations or read attributes the query did not select; fix the code, not the setting.

`bin/leb-install` is replaced by `engineering:install` and only prints that command. The kit now ships inside the package, so the app no longer needs a clone of this repository. Delete what the old kit installed (the installer prints `Old kit found: delete <paths>.` for the first two and deletes nothing):

- the `laravel-engineering-blueprint/` folder in the app;
- the `.cursor/skills/laravel-engineering` and `.cursor/skills/leb-generate-crud` links;
- `.cursor/rules/laravel-engineering.mdc` and `.cursor/rules/laravel-blade-views.mdc`;
- with `--global`: the `laravel-engineering` and `leb-generate-crud` links in `~/.cursor/skills`, `~/.agents/skills` and `~/.claude/skills`;
- in `AGENTS.md`, `CLAUDE.md` and `GEMINI.md` written by the old kit, the lines that point to those skills. The installer adds its own marked block to these files and keeps the rest.

Code generated from now on differs slightly (no action needed for code you already have):

| Area | What changed |
|---|---|
| Actions, Services, CRUD actions | The Data parameter is named for its role (`$orderData`), not `$data`. |
| `make:action --transaction` | The `DB::transaction` closure no longer has a `use` clause the body does not need. |
| `bootstrap/providers.php` | `make:module` and the tenancy setup write imported class names, sorted, as Pint does. |
| `config/tenancy.php` | `tenant_model` is set as `Tenant::class` with `use App\Models\Tenant;`. The old `\App\Models\Tenant::class` form is still recognized. |
| `InteractsWithPermissions` | Test role names use an xxh128 hash instead of sha1. Tests that hard-code a `test-role-…` name need the new one. |
| `make:crud --schema` | Needs `symfony/yaml`, which a fresh Laravel app does not have: `composer require symfony/yaml`. |

## Unreleased (after 1.0.0): security fixes

| Area | What changed | What to do |
|---|---|---|
| Nested CRUD (`make:nested-crud`, `--nested-under`) | Generated code took the parent id from the request body and crashed (500) on `show`/`update`/`destroy`. New output binds the parent in every action, merges the parent key from the route in the Store/Update requests, and returns 404 for a child of another parent. | **Fix existing nested CRUDs.** Either delete and re-generate them, or by hand: (1) add `Order $order, ` as the first parameter of every controller action; (2) add `abort_unless($orderLine->order()->is($order), 404);` to `show`, `update` and `destroy`; (3) add `prepareForValidation()` merging `order_id` from `$this->route('order')` to both requests. See `docs/NESTED-RESOURCES.md`. |
| Published `request.stub`, `controller.stub`, `controller-api-envelope.stub` | Gained `{{ prepareForValidation }}`, `{{ parentParameter }}`, `{{ nestedGuard }}`. | Re-publish or add them; `--nested-under` refuses a stub without them. Non-nested CRUD works with older published stubs. |
| Idempotency middleware | The storage key now includes the HTTP method and path. | Nothing; keys stored before the deploy stop matching, so a retry in flight during the deploy runs once more. Keep the DB unique constraint for money/stock. |
| Schema DSL | Names and identifiers are validated; `onDelete` must be `restrict`, `cascade`, `set null` or `no action`; composite `primaryKey` is refused by `make:crud`. | Fix schemas the command now rejects (the message names the field). Replace composite keys with `id` + `unique: [[…]]`. |
| `feature` middleware | Without a key it throws. | Use `feature:<key>`. |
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
