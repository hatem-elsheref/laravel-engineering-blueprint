# AI engineering workflow (target)

Part of the **AI Engineering Kit** ([PRODUCT.md](./PRODUCT.md)). Agents should follow this loop; humans can use the same checklist in review.

## Steps

1. **Understand the project** — Read `AGENTS.md` and `.ai/guide/` in the app (cut from [CODE-STANDARD.md](./CODE-STANDARD.md)), and the profile in `config/blueprint.php`.
2. **Plan small PRs** — One purpose per PR, within the size limits in [GOVERNANCE.md](./GOVERNANCE.md) §7; split larger work into a chain.
3. **Read the rules that apply** — The topic files for the work at hand; the optional topics (modules, tenancy, features and settings, permissions) when the app has them.
4. **Write the code** — Test first (Pest), then the code, following [CODE-STANDARD.md](./CODE-STANDARD.md). The generators (`make:module`, `make:action`, `make:crud`, …) are optional helpers; their output is a first draft held to the same standard.
5. **Run verification** — `composer check` (Pint, Larastan level 6, Pest with the arch tests) and `composer pr-size`. Agents with hooks are also stopped by `composer check:dirty` ([GOVERNANCE.md](./GOVERNANCE.md) §6).
6. **Architecture check** — With modules: `php artisan engineering:architecture`; no business logic in controllers; migrations only in global paths.
7. **Commit and report** — Commit with the format in [GOVERNANCE.md](./GOVERNANCE.md) §8. Report anything left undone or unsafe (schema unsupported, auth not configured, missing idempotency, a transactional flow that needs its own Action design).

## Skills & install

`php artisan engineering:install` writes the guide, checks and hooks into the app ([GOVERNANCE.md](./GOVERNANCE.md)).

Skills: **build-feature** (plan, test, code, check, size, commit) and **review-change** (checklist over the agent's own diff).

## When to refuse

- Phase 0 spec conflict without amendment
- Generating CRUD for inventory/financial **transactional** flows without explicit Action design
- Storing tenant business data in central DB
- Enabling features only in UI without route/action enforcement

## Enforcement

The installed checks and hooks enforce what can be counted: strict models, Pest arch tests, Larastan (with the module-boundary rules when the profile has modules), Pint, `engineering:pr-size` in CI and the `commit-msg` hook ([GOVERNANCE.md](./GOVERNANCE.md) §4). The rest is the guide and the **review-change** skill.
