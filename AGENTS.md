# This repository

**Laravel Engineering Blueprint** — the Laravel package `best/laravel-engineering-blueprint` plus the AI code governance kit that `engineering:install` writes into apps. It is not a Laravel app.

| Path | What |
|------|------|
| `src/` | Package code (commands, features, settings, tenancy) |
| `config/blueprint.php` | Package config |
| `stubs/` | Generator stubs rendered by the commands |
| `tests/` | Pest tests |
| `docs/` | Phase 0 specs (approved; the design authority); living audit in `docs/ENGINEERING-AUDIT.md` |
| `docs/CODE-STANDARD.md`, `docs/GOVERNANCE.md` | The code standard the guide is cut from; what the install writes, the checks and the hooks |
| `kit/guide/` | `AGENTS.md`, topic files and skills installed into `.ai/` |
| `kit/adapters/` | Per-agent files that point to `AGENTS.md` (Claude, Cursor, Gemini, Copilot) and their hooks |
| `kit/checks/` | Arch test, Larastan, Pint, CI workflow, PR template and `commit-msg` hook installed into apps |
| `bin/e2e` | Builds real Laravel apps for every profile and checks them |

When editing this repo:

- **Phase 0 authority:** `docs/PHASE-0.md` and the linked specs (`docs/DOCUMENT-HIERARCHY.md`); amend specs first, then sync `rules.md` and `kit/` (guide, adapters, checks) when narrative or agent instructions should match.
- Keep `rules.md` as narrative/history; approved design lives in `docs/*.md`. The synced header in `rules.md` lists current commands and points to specs.
- Run `composer check` (Pint, PHPStan level 6, Pest) before finishing a change. Run `bin/e2e` for changes to generators, install or tenancy.
- When a command's behavior changes, update `README.md`, the docs, `site/` (English and Arabic) and the kit guide to match. Guide topic files are cut from `docs/CODE-STANDARD.md`; change both together.
- To try the kit in a real app, run `php artisan engineering:install` there; `bin/e2e` does this for every profile.

For Laravel application work in another project, run `composer require best/laravel-engineering-blueprint` and `php artisan engineering:install` there, then follow that project's `AGENTS.md`.
