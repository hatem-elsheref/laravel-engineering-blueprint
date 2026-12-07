# Laravel Engineering Blueprint (LEB)

**A standardized engineering system** for building maintainable Laravel applications with humans and AI agents — delivered as three integrated parts:

1. **Engineering Standard** — approved specs in [`docs/`](docs/) (architecture, tenancy, features, boundaries).
2. **Laravel Toolkit** — package `best/laravel-engineering-blueprint`: modular monolith, `make:*` generators, features, settings, tenancy profiles.
3. **AI Engineering Kit** — `kit/` + `bin/leb-install` for Cursor, Codex, Claude, Antigravity, Gemini.

See [`docs/PRODUCT.md`](docs/PRODUCT.md), [`docs/ENGINEERING-AUDIT.md`](docs/ENGINEERING-AUDIT.md), and [`docs/ROADMAP.md`](docs/ROADMAP.md) for product model, audit findings, and remaining priorities (cursor pagination, tenancy and generated-code regression tests, stub matrix coverage).

- PHP 8.3+, Laravel 12 and 13
- Version 1.0.0 (latest tag); `main` also holds the changes listed under *Unreleased* in [CHANGELOG.md](CHANGELOG.md) (permissions, `make:service`)
- Few dependencies by design: features, settings, DTOs, idempotency and module-boundary checks are built in; spatie/laravel-permission, stancl/tenancy and Sanctum are optional and only needed for the matching profile or flag
- Design authority: [docs/PHASE-0.md](./docs/PHASE-0.md) (approved)

## Install

```bash
composer require best/laravel-engineering-blueprint
php artisan engineering:install --profile=modular
php artisan engineering:about
```

Production-oriented config and CRUD flags: [docs/PRODUCTION-DEFAULTS.md](./docs/PRODUCTION-DEFAULTS.md).

## Start a new project

`bin/new-app` and `bin/leb-install` live in the repository, not in the Composer package (they are `export-ignore`d). Clone this repository to use them, or use `composer require` + `engineering:install` inside an existing app.

```bash
bin/new-app ~/Sites/shop --profile=saas --locales=en,ar
```

Builds a fresh Laravel app with secure defaults (Sanctum, `route_auth`, web auth, permissions example) unless you pass **`--demo`** for an explicit open sandbox. See [docs/AUTHENTICATION.md](./docs/AUTHENTICATION.md) (greenfield vs package opt-in) and [docs/PRODUCTION-DEFAULTS.md](./docs/PRODUCTION-DEFAULTS.md).

Options: `--profile=basic|modular|saas|tenant-saas`, `--locales=en,ar` (first = default), `--laravel=^13.0`, `--no-example`, `--demo`. For `tenant-saas` it also installs stancl/tenancy and creates a `demo` tenant (`http://demo.localhost:8000`).

## Profiles

| Profile | What you get |
|---------|--------------|
| `basic` | Package conventions, no modules |
| `modular` | Modules in `app/Modules/` (default) |
| `saas` | `modular` + features and settings in the app database |
| `tenant-saas` | `saas` + stancl/tenancy (`composer require stancl/tenancy:^3.10`), one database per tenant, features and settings in each tenant database |

Every profile also installs AI code governance: `AGENTS.md` and a guide in `.ai/`, adapters and hooks for the chosen agents (`--agents=claude,cursor,codex,gemini,copilot`, default `claude,cursor`), arch tests, Larastan, Pint, a CI workflow, Composer scripts `check`, `check:dirty` and `pr-size`, and strict models. `--frontend=blade|api` picks the views or API guide; `--web-url=` (repeatable, API only) sets CORS; `--git-hooks`/`--no-git-hooks` controls the commit-msg hook. It needs `composer require --dev larastan/larastan:^3 pestphp/pest:^4` first. See [docs/GOVERNANCE.md](docs/GOVERNANCE.md).

`engineering:install` is safe to re-run. Moving to a profile with fewer capabilities asks for confirmation (non-interactive runs need `--allow-downgrade`, and `--force` also allows it); it warns about modules the change breaks. `--force` overwrites `config/blueprint.php` (the old file is backed up to `config/blueprint.php.bak`; an existing backup is kept and the new one gets a timestamp suffix).

## Commands

| Command | Does |
|---------|------|
| `engineering:about` | Version and environment compatibility |
| `engineering:architecture` `[--path=]` | Scan modules for cross-module import violations (not available on the `basic` profile) ([MODULE-BOUNDARIES.md](docs/MODULE-BOUNDARIES.md)) |
| `engineering:check` `[--dirty]` | Run `composer check`; with `--dirty`, Pint, Larastan and `pest --dirty` on the changed PHP files only, within 120 s in total (the full check has no timeout). Exits with the first failing step's code ([docs/GOVERNANCE.md](docs/GOVERNANCE.md)) |
| `engineering:hook {stop\|format\|commit-msg} [file] [--agent=claude\|cursor]` | Agent and git hooks: `stop` blocks an agent (exit 2, or a Cursor `followup_message`) while `engineering:check --dirty` fails, letting the 4th stop in a row through; `format` runs Pint on an edited PHP file; `commit-msg` checks the message format ([docs/GOVERNANCE.md](docs/GOVERNANCE.md)) |
| `engineering:pr-size` `[--base=origin/main] [--lines=] [--files=]` | Fail (exit 1) when the change against the base is over 300 lines or 10 files, tests, lockfiles, `lang/*.json` and migrations excluded; exit 2 for an unknown base ([docs/GOVERNANCE.md](docs/GOVERNANCE.md)) |
| `engineering:install [--profile=] [--allow-downgrade] [--force] [--permissions] [--secure] [--agents=] [--frontend=blade\|api] [--web-url=]... [--git-hooks\|--no-git-hooks]` | Set or change the project profile and install AI code governance ([docs/GOVERNANCE.md](docs/GOVERNANCE.md)); `--permissions` sets up roles and permissions (needs spatie/laravel-permission); `--secure` turns on route auth for generated CRUD ([AUTHENTICATION.md](docs/AUTHENTICATION.md)); `--force` also backs up and replaces governance files you edited |
| `make:module {name} [--api] [--web] [--central]` | Module with `Provider.php` and optional `routes/api.php`, `routes/web.php`; `--central` = platform module (tenant-saas) |
| `make:dto {module} {name} [--fields=]` | Typed, immutable Data class |
| `make:action {module} {name} [--data=] [--transaction]` | Action (one business operation) |
| `make:service {module} {name} [--data=]` | Service (shared business capability across Actions) |
| `make:crud {module} {entity} [--api] [--web] [--fields=\|--schema=] [--feature=] [--permissions [--owned]] [--open-policy] [--auth=] [--api-envelope] [--nested-under=Parent]` | Full CRUD; `--schema=` YAML (see `docs/SCHEMA-DSL.md`); policies deny everything until you choose `--permissions`, `--open-policy` (demo) or write the policy |
| `make:nested-crud {module} {parent} {entity} [--fields=\|--schema=] [--permissions] [--open-policy] [--auth=] [--api-envelope]` | Child JSON API under a parent: the parent comes from the URL, children of another parent are 404 (`docs/NESTED-RESOURCES.md`) |
| `tenant:create {name} [--domain=] [--database=] [--existing-database]` | Create a tenant (tenant-saas), safe to re-run |
| `feature:list`, `feature:enable {key}`, `feature:disable {key}` `[--tenant=]` | Platform admin feature control |
| `permissions:sync [--prune] [--tenant=*] [--central]` | Create the defined permissions and roles; `--tenant`/`--central` for tenant-saas. A database without the permission tables is reported with the migrate command to run (exit 1) |
| `features:sync [--tenant=*]` | Add newly defined features with their defaults; without `--tenant` = all tenants |
| `setting:list`, `setting:set {key} {value}` `[--tenant=]` | Platform admin settings (value read as JSON when it parses, otherwise plain text) |

`--tenant` is required in `tenant-saas` and refused in `saas`.

Field types for `--fields`: `string`, `int`, `float`, `bool`, `array`, `Carbon\CarbonImmutable`; prefix `?` for nullable. Example: `--fields="name:string,quantity:int,note:?string"`.

## What `make:crud` generates

Example: `php artisan make:crud Orders Order --api --web`. The entity must be singular (and not uncountable for `--web`).

| Side | Files |
|------|-------|
| Shared (both sides) | `Models/Order.php`, migration, `database/factories/Orders/OrderFactory.php`, `Requests/StoreOrderRequest.php`, `Requests/UpdateOrderRequest.php`, `Data/OrderData.php`, `Actions/CreateOrder.php`, `UpdateOrder.php`, `DeleteOrder.php`, `Queries/ListOrders.php`, `Policies/OrderPolicy.php` |
| `--api` | `Controllers/OrderController.php`, `Resources/OrderResource.php`, route in `routes/api.php`, `tests/Feature/Modules/Orders/OrderApiTest.php` |
| `--web` | `Controllers/OrderPageController.php`, views in `resources/views/orders/orders/{index,create,edit,show,_form}.blade.php`, route in `routes/web.php`, `tests/Feature/Modules/Orders/OrderWebTest.php` |

- Run once with one side and add the other later; it reuses the existing fields and feature gate.
- Pages are plain Blade (no JS) and extend `config('blueprint.layout')`. The layout `resources/views/layouts/blueprint.blade.php` is created once.
- Tests are Pest; they are skipped with a message if Pest is missing.
- Default policy is **deny-by-default** (guests and signed-in users get 403 until you implement the policy). For production use `--permissions`; for local demos use `--open-policy` or `bin/new-app --demo`. **Route auth** is opt-in on `make:crud` (config or `--auth`); new apps: [`docs/AUTHENTICATION.md`](docs/AUTHENTICATION.md). See [`docs/SECURITY-GENERATION.md`](docs/SECURITY-GENERATION.md). Guests get 403 also for ids that do not exist.
- `--permissions` (needs `engineering:install --permissions`): the policy checks `<uri>.view/create/update/delete`, the group is added to `Permissions::groups()`, and the generated tests prove the rules. Grant it to a role in `roles()` and run `permissions:sync`. If the group already exists without an ability this CRUD checks, it warns and names it. `--owned` adds `user_id`, scopes the list to the user's records and answers 404 for records they may not view; `<uri>.any` widens what they hold to every record. See [docs/PERMISSIONS.md](./docs/PERMISSIONS.md).
- `--feature=orders` adds `->middleware('feature:orders')` to the routes (saas, tenant-saas).
- Generated web tests fail with 419 if config is cached (`php artisan optimize`). Run `php artisan optimize:clear` before tests.

## Route names

| Route | Name |
|-------|------|
| API | `api.<uri>.*` (e.g. `api.orders.index`) |
| Web | `<uri>.*` (e.g. `orders.index`) |
| Central module (tenant-saas) | `central.api.<uri>.*`, `central.<uri>.*` |

Enable route auth via `blueprint.route_auth` / `route_auth_web`, `make:crud --auth=…`, or greenfield `bin/new-app` — not automatic on every `make:crud`. Details: [`docs/AUTHENTICATION.md`](docs/AUTHENTICATION.md).

## Config (`config/blueprint.php`)

| Key | Meaning |
|-----|---------|
| `profile` | Set by `engineering:install` |
| `module_path` | Module folder inside `app/` (default `app/Modules`) |
| `shared_path` | Shared folder inside `app/` (default `app/Shared`) |
| `stub_path` | Your own stubs folder (null = published `stubs/blueprint/` or package stubs) |
| `default_profile` | Profile used when none is given (`modular`) |
| `layout` | Blade layout the generated pages extend (`layouts.blueprint`) |
| `locales` | Languages the app serves (`['en']`; e.g. `['en', 'ar']`) |
| `rtl_locales` | Right-to-left languages (`ar`, `fa`, `he`, `ur`) |
| `features` | Feature definitions class (null = `<shared_path>/Features/Features`) |
| `settings` | Setting definitions class (null = `<shared_path>/Settings/Settings`) |
| `permissions` | Permission definitions class (null = `<shared_path>/Permissions/Permissions`) |
| `central_permissions` | tenant-saas: central-side definitions (null = `<shared_path>/Permissions/CentralPermissions`) |
| `super_admin` | Role that passes every permission check (`super-admin`) |
| `permission_guard` | Guard for permissions and roles (`web`); must be the User model's guard |
| `tenant_seeder` | Seeder run by `tenant:create` (`Database\Seeders\TenantSeeder`) |
| `tenant_domain` | Base tenant domain, env `BLUEPRINT_TENANT_DOMAIN`; tenants are `<name>.<base>` |
| `schema_paths` | Folders searched for `make:crud --schema=` files (`['schemas']`) |
| `route_auth`, `route_auth_web` | `"sanctum"` / `"auth"` adds auth middleware to generated API / web routes (`null` = none) |
| `api_envelope` | `true` makes `make:crud --api` use the `{ data, meta }` envelope (same as `--api-envelope`) |
| `pagination` | `per_page` (15) and `max_per_page` (100) for generated index endpoints |
| `idempotency` | `header`, `ttl`, `lock_seconds`, `wait_seconds` for the optional `idempotent` route middleware ([docs/IDEMPOTENCY.md](docs/IDEMPOTENCY.md)) |
| `architecture` | Rules used by `engineering:architecture` ([docs/MODULE-BOUNDARIES.md](docs/MODULE-BOUNDARIES.md)) |
| `pr_size` | `lines`, `files` and `exclude` patterns used by `engineering:pr-size` ([docs/GOVERNANCE.md](docs/GOVERNANCE.md)) |
| `strict` | `true` turns on strict models outside production, refuses destructive DB commands in production and uses immutable dates (default `false`; `engineering:install` writes `true`) ([docs/GOVERNANCE.md](docs/GOVERNANCE.md)) |
| `support.php`, `support.laravel` | Minimum supported versions |

## Customizing stubs

```bash
php artisan vendor:publish --tag=blueprint-stubs
```

Stubs are copied to `stubs/blueprint/` and used automatically (or set `blueprint.stub_path`). A stub with leftover placeholders, a missing class, a missing `->names('api.<uri>')`, or one that would drop a requested feature gate is refused before anything is written. See [stubs/README.md](./stubs/README.md).

## PHPStan module boundaries

`engineering:architecture` scans `use` imports. For deeper checks (FQCN static calls, `new`, `::class`, extends/implements), add to your app's `phpstan.neon`:

```neon
includes:
    - vendor/best/laravel-engineering-blueprint/phpstan/blueprint-module-boundaries.neon
```

Defaults match `config/blueprint.php` → `architecture.*`. See [docs/MODULE-BOUNDARIES.md](docs/MODULE-BOUNDARIES.md).

## Tenancy, features, settings

- **Tenancy** ([docs/TENANCY.md](./docs/TENANCY.md)): tenant modules use the `tenant` middleware group (subdomain); `--central` modules answer only on central domains. Tenant migrations live in `database/migrations/tenant` (`php artisan tenants:migrate`). Use `CACHE_STORE=redis` (or memcached). Test helper: `Best\Blueprint\Testing\InteractsWithTenancy`.
- **Features** ([docs/FEATURES.md](./docs/FEATURES.md)): `Feature::enabled()`, route middleware `feature:a,b`, job middleware `RequireFeature`, Blade `@feature`. Writes only through console commands.
- **Settings** ([docs/SETTINGS.md](./docs/SETTINGS.md)): typed `Setting::get()`; `Setting::set()` only for tenant-editable settings through their Gate ability.
- **Permissions** ([docs/PERMISSIONS.md](./docs/PERMISSIONS.md)): optional, needs `composer require spatie/laravel-permission` (8 or later; teams mode is not supported) then `engineering:install --permissions` and `php artisan migrate`. Roles live in `app/Shared/Permissions/Permissions.php` (`CentralPermissions` for the tenant-saas central side), written to the database by `permissions:sync`; a `super-admin` role passes every check. A tenant-saas app with existing tenants runs `php artisan migrate && php artisan tenants:migrate && php artisan permissions:sync && php artisan permissions:sync --central`. `permission_guard` must be the User model's guard. Test helper: `Best\Blueprint\Testing\InteractsWithPermissions`.

## Languages

The generated Blade pages and the package's own messages are translatable (`__()` with English keys); Arabic ships for the package strings.

```php
// config/blueprint.php
'locales' => ['en', 'ar'],          // languages the app serves
'rtl_locales' => ['ar', 'fa', 'he', 'ur'],
```

- Request language: the request's own choice first (the visitor's pick via `/locale/{code}`, route `blueprint.locale`, stored in the session, also for JSON calls from those pages; then `Accept-Language` for API calls), then the `app.language` setting (saas and tenant-saas), then the app default.
- The layout sets `<html lang dir>` (right-to-left for Arabic) and shows a language switcher when more than one language is configured.
- `make:crud --web` adds entity and field names to `lang/<locale>.json` to translate.
- Laravel's validation messages: `php artisan lang:publish`, then add `lang/ar/validation.php`.
- Laravel's error pages (403, 404, …) show translated titles; their layout is Laravel's (`<html lang="en">`). For right-to-left error pages run `php artisan vendor:publish --tag=laravel-errors` and set `lang`/`dir` in `resources/views/errors/layout.blade.php` like the blueprint layout.

## Agent kit

`bin/leb-install` copies the docs, skills, rules and a reference copy of the stubs into a project and wires agent entry files.

```bash
# Project-local (recommended): skills, rules, docs, stubs under ./laravel-engineering-blueprint/
./bin/leb-install /path/to/your/laravel-app

# Also wire Cursor + cross-agent entrypoints in the project root
./bin/leb-install /path/to/your/laravel-app --link-agents

# Global skills only (~/.cursor/skills, ~/.agents/skills, ~/.claude/skills)
./bin/leb-install --global

# Preview
./bin/leb-install /path/to/your/laravel-app --dry-run

# Components
./bin/leb-install TARGET --only skills,rules
./bin/leb-install TARGET --skip stubs
```

The target must be a Laravel project (it has an `artisan` file); pass `--force` to install elsewhere. Re-running is safe: a real folder or an edited Cursor rule in the way is moved to `<path>.bak` (or `<path>.bak.<timestamp>` when a backup already exists), never deleted; the script stops on the first failed copy.

The `laravel-engineering-blueprint/` folder is safe to commit. Its `stubs/` copy is reference only; the commands use the package stubs (or your published ones).

| Harness | What gets installed |
|---------|---------------------|
| **Cursor** | `.cursor/rules/*.mdc`, `.cursor/skills/` (symlinks), `AGENTS.md` |
| **Claude Code** | `~/.claude/skills/` or project skills via symlink; `CLAUDE.md` |
| **Codex / Copilot CLI** | `~/.agents/skills/` + project `AGENTS.md` |
| **Antigravity / Gemini** | Same skills path + `GEMINI.md` |
| **Any agent** | Read `docs/CONSTITUTION.md` + `AGENTS.md` |

Agents must use the commands above; they never fill stubs by hand.

## Repository layout

| Path | Purpose |
|------|---------|
| `src/`, `config/`, `stubs/` | The package |
| `tests/` | Pest tests |
| `docs/` | Phase 0 specs (approved) |
| `kit/skills/`, `kit/rules/` | Agent skills, Cursor rules, `AGENTS.md` / `CLAUDE.md` / `GEMINI.md` templates |
| `rules.md` | Long Arabic/English engineering guide |
| `bin/leb-install`, `bin/e2e` | Kit installer; end-to-end check |

## Development

```bash
composer check   # Pint, PHPStan (level 6), Pest
bin/e2e          # builds real Laravel apps for every profile
```

CI runs in `.github/workflows/ci.yml`.

## Status

All phases (0–10) are done; version 1.0.0 is prepared. Publishing steps: [RELEASING.md](RELEASING.md). Changes: [CHANGELOG.md](CHANGELOG.md); upgrading: [UPGRADE.md](UPGRADE.md).

## License

MIT — see [LICENSE](LICENSE).
