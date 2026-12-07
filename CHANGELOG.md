# Changelog

All notable changes to `best/laravel-engineering-blueprint`. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- **AI code governance** — `engineering:install` (every profile) writes `AGENTS.md`, a guide and skills in `.ai/`, adapters and hooks for the chosen agents (`--agents=claude,cursor,codex,gemini,copilot`), `tests/Arch/StandardTest.php`, Larastan level 6, Pint, `.github/workflows/blueprint.yml`, a PR template, the Composer scripts `check`, `check:dirty` and `pr-size`, and an optional git `commit-msg` hook (`--git-hooks`). `--frontend=blade|api` picks the views or API guide; `--web-url=` sets CORS for an API. Files you edited are kept (`--force` backs them up first); files the installer did not write get a marked block or merged hooks. It needs `larastan/larastan` and `pestphp/pest` and never runs Composer. See `docs/GOVERNANCE.md` and `docs/CODE-STANDARD.md`.
- `engineering:pr-size` — fails a change over 300 lines or 10 files against the base (tests, lockfiles, `lang/*.json` and migrations not counted); config `blueprint.pr_size`.
- `engineering:check [--dirty]` and `engineering:hook {stop|format|commit-msg}` — the checks and the agent and git hooks behind governance.
- `blueprint.strict` — strict models outside production, destructive DB commands refused in production, immutable dates. Default `false`; `engineering:install` writes `true` into the app's config.
- **`make:service`** — generates a module `Services/` class (optional `--data=`), same safety rules as `make:action`; see `docs/ACTIONS.md`.
- **Permissions** (optional, `spatie/laravel-permission`): `engineering:install --permissions`, definitions classes (`Permissions`, `CentralPermissions` in tenant-saas), `permissions:sync` (`--prune`, `--tenant`, `--central`), built-in super-admin, `make:crud --permissions` (policy checks named permissions, generated tests) and `--owned` (per-user records, `<group>.any`), `InteractsWithPermissions` test helper, per-tenant permission cache. See `docs/PERMISSIONS.md`.
- Documentation site (English and Arabic) in `site/`, published with GitHub Pages.

### Security
- **Installed CI (`blueprint.yml`)**: scans each PR's commits for leaked secrets with gitleaks (a pinned release checked against its SHA-256, findings redacted), and runs `composer audit`, which fails on a dependency with a known vulnerability. PR size and commit messages are now reported even when an earlier check failed.
- **Nested CRUD (`make:nested-crud`, `--nested-under`)**: the parent key now comes from the route, never from the request body, so a client can no longer create a child under another parent or move it (mass assignment). `show`, `update` and `destroy` bind the parent and return 404 for a child of another parent. Before, `show`/`update`/`destroy` also failed with a `TypeError` (500), because the un-typed parent parameter was passed into the child argument. Re-generate nested CRUDs made with an earlier version, or apply the same three changes by hand (see `docs/NESTED-RESOURCES.md`).
- **Idempotency**: the storage key now includes the HTTP method and the request path. Before, one `Idempotency-Key` reused on two records of the same named route (`/orders/1/cancel`, `/orders/2/cancel`) replayed the first record's response for the second, which was never processed. Keys stored before upgrading no longer match (a retry in flight during the deploy runs once more).
- **Schema DSL**: every schema value that is written into generated PHP or SQL is validated (field names, `references`, `onDelete`, filter query names, relation and scope names, `foreignKey`, index columns, enum and model class names). Before, a crafted schema could inject PHP into generated files, and an `enum:` such as `../Models/Order` could overwrite files outside `Enums/`.
- `/locale/{code}` only redirects back to the same host; a `Referer` from another site goes to `/` (open redirect).

### Changed
- `make:crud` refuses composite primary keys (`primaryKey.columns`): Eloquent updates and deletes by one column, so the generated actions changed every row sharing the first column. Use `id` plus `unique: [[…]]`.
- `make:crud --owned` with `--nested-under` is refused (the owner scope would silently drop the parent scope).
- `make:crud` reuses an existing enum file with identical cases and refuses to overwrite one with different cases.
- The `feature` route middleware without a key throws instead of letting every request through.
- Generated Actions, Services and CRUD actions name the Data parameter for its role (`$orderData`), not `$data`.
- `make:action --transaction` no longer adds a closure `use` clause the body does not need.
- `make:module` and the tenancy setup write `bootstrap/providers.php` with imported, sorted class names, as Pint does.
- The tenancy setup sets `tenant_model` in `config/tenancy.php` as `Tenant::class` with `use App\Models\Tenant;` (the `\App\Models\Tenant::class` form is still recognized).
- `InteractsWithPermissions` names test roles with an xxh128 hash instead of sha1 (Pest's security preset rejects sha1).
- `make:crud --schema` without `symfony/yaml` refuses with `composer require symfony/yaml`; `composer.json` suggests the package.
- Generated code passes Pint and Larastan level 6, and `bin/e2e` runs `composer check` in every profile.
- `engineering:install --force` keeps an existing `config/blueprint.php.bak` and writes a timestamped backup instead.
- CI: read-only token, concurrency group, Composer download cache, no duplicate stress run.

### Removed
- The old agent kit: `kit/skills/` (`laravel-engineering`, `leb-generate-crud`), `kit/rules/` (Cursor rules and agent templates) and `kit/tools/`. The guide in `kit/guide/` replaces them, and the docs bundle is no longer copied into apps.
- `bin/leb-install` no longer installs anything; it prints `php artisan engineering:install` and exits 1. See `UPGRADE.md` for the files to delete.

### Fixed
- Generated factories use `Parent::factory()` for a constrained foreign key whose model exists (before: a random id from 1 to 100, which broke the foreign key constraint in the generated tests).
- Nested CRUD generated tests: the validation test no longer expects an error on the parent key (it comes from the route).
- Schema `foreignId` with `unique: true` or `default:` now creates the unique index and default (modifiers were chained after `constrained()` and ignored).
- Schema string and JSON defaults, enum values and scope literals keep double quotes as written (`addslashes` turned `"` into `\"`).
- Schema `foreignId` and `hasMany` related models use the configured module namespace (`blueprint.module_path`), not always `App\Modules`.
- `make:crud --web` no longer wipes a `lang/<locale>.json` that is not valid JSON; it warns and leaves the file alone.
- If writing generated files fails, files that already existed are restored instead of deleted.
- `Accept-Language` entries with `q=0` are treated as "not acceptable".
- tenant-saas: `/locale/{code}` on a tenant domain switched nothing and answered 403 (it ran as a central request); it now runs inside the tenant, and an unknown domain gets 404.
- tenant-saas: a session cookie from another tenant (or the central app) no longer locks the visitor out with a permanent 403; the session is emptied and given a new id, so they can sign in again.
- The language picked with `/locale/{code}` now applies to JSON and XHR calls from the same pages; `Accept-Language` is used only when the session has no choice.
- Idempotency tests no longer reuse a stale file cache between runs.
- Idempotency middleware: multipart requests now include form fields and uploaded files in the fingerprint (before, different uploads with one key could replay the first response); guests are scoped by session or IP and user agent instead of one shared `guest` bucket; `Set-Cookie` headers are no longer stored and replayed; streamed and file responses are not stored.
- `make:crud`: rule strings are written as properly escaped PHP (a quote or `\\` in a schema `regex` no longer breaks or changes the generated rule); custom rule classes (`rules:` in a schema) are generated as `new \App\Rules\X()` objects instead of quoted strings; a regex that already escapes `/` is no longer escaped twice.
- Schema enums: cases that do not map to a valid PHP case name (`1st`), map to the same name (`in-progress` and `in_progress`), or are listed twice are rejected with a clear message.
- README showed version 0.8.0; the language order, downgrade, `setting:set` value and docs examples (features, settings, tenant domains, upgrade steps) now match the code.

## [1.0.0] - 2026-11-03

First stable release. Upgrading from a 0.x version: see [UPGRADE.md](UPGRADE.md).

### Added
- **Profiles** — `engineering:install --profile=basic|modular|saas|tenant-saas`: records the profile in `config/blueprint.php`, safe to re-run, guards downgrades (`--allow-downgrade`), backs up the config on `--force`, warns about modules a profile change breaks.
- **Generators** — `make:module` (`--api`, `--web`, `--central`), `make:dto`, `make:action`, `make:crud` (`--api`, `--web`, `--fields`, `--feature`): JSON API and Blade pages on one shared backend (model, migration, factory, requests, data, actions, query, policy), Pest tests for every endpoint, overridable stubs, everything validated before anything is written, rollback on failure.
- **Multi-tenancy** (`tenant-saas`, stancl/tenancy ^3.10) — setup during install, retry-safe `tenant:create`, `tenant`/`central` route groups, tenant-aware generators, `InteractsWithTenancy` testing helper, sessions scoped per tenant, database queue pinned to the central connection.
- **Features and settings** (`saas`, `tenant-saas`) — definitions in code, state per tenant, `feature:` route middleware, `RequireFeature` job middleware, `@feature` Blade directive, typed `Setting::get/set` with Gate abilities, platform-admin commands (`feature:*`, `features:sync`, `setting:*`).
- **Interface translations** — `__()` in all generated pages and package messages, Arabic for the package strings, per-request language (`Accept-Language`, `/locale/{code}`, `app.language` setting, app default), right-to-left layout, `blueprint.locales`.
- **Tooling** — `engineering:about`, `bin/new-app` (ready-to-work app per profile), `bin/e2e` (real apps for every profile), CI for PHP 8.3/8.4 × Laravel 12/13, PHPStan level 6, Pint.

## [0.9.0] - 2026-11-03
### Added
- `bin/new-app` starter generator; translated Laravel authorization and error-page messages.

## [0.8.0] - 2026-11-03
### Added
- Blade CRUD (`make:crud --web`), interface translations, whole-package security pass (session scoping, tenant database guards, array element validation).
### Changed
- API CRUD routes are named `api.<uri>.*`; `features`/`settings` config default to `null` (derived from `shared_path`).

## [0.7.0] - 2026-11-03
### Added
- Features and settings.

## [0.6.0] - 2026-11-03
### Added
- Multi-tenancy with stancl/tenancy.

## [0.5.0] - 2026-11-03
### Added
- `make:crud` (JSON API), `make:dto`, `make:action`, `make:module`, `engineering:install`, profiles, `engineering:about`.

[1.0.0]: https://github.com/hatem-elsheref/laravel-engineering-blueprint/releases/tag/v1.0.0
