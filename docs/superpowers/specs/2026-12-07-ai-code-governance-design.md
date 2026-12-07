# AI code governance — design

Status: approved (2026-12-07); builder check done

Replaces the direction of `2026-12-06-api-setup-and-auth-design.md`. That design generated business features (login, registration). The owner stopped it after Task 3: features like auth depend on each project, and the tool must not decide them.

## Why

The owner builds large production systems (travel and mobility: customer apps, driver apps, admin) with AI agents writing most of the code. Left alone, agents write code that works but is uneven:

- N+1 queries and missing indexes;
- logic in controllers and fat classes;
- routes for methods nobody uses;
- tests skipped;
- PRs too large to review;
- commit messages and comments that read like a machine wrote them.

The owner wants **governance**: the tool is installed once into a fresh Laravel app, and from then on any agent (Claude Code, Cursor, Codex, Gemini, Copilot) writes code to one strict standard:

- the way the Laravel core team writes Laravel itself;
- organized, fast, secure and easy to test;
- readable by a junior developer;
- shipped in small PRs with professional messages.

The owner only talks about the business. Code quality matters as much as the feature working.

## Goals

1. **One install command** puts the standard into the project. The command is `composer require` followed by `php artisan engineering:install`. It installs:
   - (a) a short guide every agent reads;
   - (b) checks that fail when the standard is broken;
   - (c) agent hooks that make the agent run the checks before it says it is done.
2. **The guide teaches how to write code, not which commands to run.** It covers structure, naming, routes, validation, authorization, Eloquent and database, API responses, queues, caching, security, tests, code style ("must not look AI-written"), and git (PR size, commit and PR messages). Each rule is one line. Rules that need it get a short "write this / not this" example.
3. **Checks catch what can be counted.** They catch:
   - N+1 queries (strict models);
   - layer violations (Pest arch tests);
   - type errors (Larastan);
   - style (Pint);
   - debug leftovers;
   - PR size (CI);
   - commit message format (git hook).
4. **No bloat.** The default install adds only the governance files. Everything else stays opt-in: modules, generators, tenancy, features, settings, permissions, idempotency.
5. **Works with any agent.** `AGENTS.md` is the single source. Each agent gets a thin adapter that points to it, so nothing is duplicated.

## Non-goals

- Business features of any kind (login, registration, payments). The guide says *how* to write them when a project needs them.
- Frontend code.
- Proving automatically that code "does not look AI-written". The guide's style rules and the review skill handle it. Only the countable parts are enforced (debug calls, comment patterns that Pint/arch tests can see).
- Rewriting the existing generators in this project. Bringing their output fully in line with the guide is a follow-up (see "Later").

## Anti-goals (failure even if it works)

- A guide so long agents skim it. Ceilings:
  - `AGENTS.md` ≤ 150 lines;
  - each topic file ≤ 120 lines;
  - each skill ≤ 100 lines.
- Rules that contradict each other or contradict Laravel's own documentation.
- Checks that are noisy or slow enough that people turn them off. `composer check` on an empty app takes under 30 s.
- Installing tenancy, permissions or generators into a project that did not ask for them.
- Overwriting a file the developer changed (`AGENTS.md`, `phpstan.neon`, workflows) without a backup.
- Hooks that loop forever or block an agent on an unrelated failure.

## Constraints

- PHP ^8.3, Laravel 12/13, Pest 4. These dev dependencies are required and installed by the user:
  - Larastan ^3;
  - Pint (already in the Laravel skeleton);
  - Pest with the arch plugin.
- The installer never runs Composer. It checks for the dev packages, refuses with the exact `composer require --dev …` line when one is missing, and writes nothing.
- Phase 0 authority (AGENTS.md of this repo): amend `docs/*.md` first. New specs:
  - `docs/GOVERNANCE.md`, which defines what gets installed and the checks;
  - `docs/CODE-STANDARD.md`, which is the source of the guide text.
- `composer check` and `bin/e2e` must pass. `bin/e2e` gains a governance run: install into a fresh app, then prove each check fails on a planted violation and passes when it is removed.
- Re-running the installer is safe:
  - a file identical to the shipped one is left alone;
  - a file the user edited is backed up as `.bak` (timestamped if one exists) and only replaced with `--force`;
  - without `--force` the installer prints `kept (edited): <path>`.

## Approaches

| | Approach | Trade-off |
|-|----------|-----------|
| **A (picked)** | Governance becomes the core of the existing package; everything else is opt-in. | One package; the installer, kit, 900 tests and e2e already exist. Needs firm limits so the governance install stays light. |
| B | A new small package just for governance; the current package becomes an add-on. | Cleanest split, but two packages to maintain and test together, and a large move. |
| C | Guide files only, copied by a script, no package. | Lightest, but the checks need code in the project anyway, and every project keeps an old copy. |

The owner picked A, as recommended.

## Decided with the owner

- **Guide first.** The agent writes the code itself following the guide. The package commands (`make:crud` and the rest) stay as optional helpers that the guide mentions. Today's kit rule "never hand-fill, use the commands" is removed.
- **Strictness level:** the guide, plus checks that fail, plus agent hooks where the agent supports them (Claude Code fully; Cursor through its hooks; others get the guide and checks).
- **PR size:** one purpose per PR, at most **300 changed lines and 10 files**. Not counted:
  - tests;
  - `composer.lock`;
  - generated lang JSON;
  - migrations' boilerplate.
  Larger work is split into a chain of PRs. CI fails above the limit. The agent checks the size before it commits.
- **Commits:**
  - Subject: a type prefix (`feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `perf`), imperative, ≤ 72 characters, no trailing period.
  - Optional body that says *why*, wrapped at 72.
  - A git `commit-msg` hook enforces this.
- **PR description:** a fixed template with three parts: what changed, why, how to test.
- **Code must not look AI-written:**
  - no comments that restate the code;
  - no docblocks that repeat the signature;
  - no generic names (`$data`, `$result`, `Helper`, `Manager`, `Util`);
  - no layers without a second user;
  - no defensive checks for cases that cannot happen;
  - no emojis;
  - Laravel's own conventions and vocabulary.
- **Auth work:** the `feat/api-auth` branch is not merged. Two pieces may be reused:
  - Task 2's URL/CORS/env writers, for the project-shape question below;
  - Task 3's `user.type` middleware, which is dropped from the default install.

## Design

### 1. What `engineering:install` asks

| Question | Flag | Effect |
|----------|------|--------|
| Profile (exists today) | `--profile=` | unchanged; `basic` now means "governance only" |
| Which agents does the team use? | `--agents=claude,cursor,codex,gemini,copilot` | which adapters are written |
| Blade pages or an API for a separate frontend/mobile? | `--frontend=blade\|api` | adds the matching topic file (`views.md` or `api.md`) to the guide. API also sets CORS from the web origins (next question) |
| Web frontend origins (API only; empty = none) | `--web-url=` (repeatable) | `config/cors.php` limited to those origins, with credentials only when they share the API's root domain. Same rules as the auth design §1; Task 2's code is reused |
| Install git hooks? | `--git-hooks` / `--no-git-hooks` | writes `.githooks/commit-msg` and runs `git config core.hooksPath .githooks` (asked first, because it changes local git config) |

Each question has a flag; `-n` uses the recorded answers or the defaults. The defaults are: agents `claude,cursor`; frontend `blade`; git hooks yes.

### 2. What gets written into the project

```
AGENTS.md                          ≤150 lines: the hard rules + where the topic files are
.ai/guide/                         topic files, each ≤120 lines, "do / don't" examples
  structure.md   naming.md   routes-and-controllers.md   validation-and-authorization.md
  database.md (Eloquent, N+1, indexes, migrations, transactions)   performance.md (queues, cache, pagination, chunking)
  api.md | views.md   security.md   testing.md   style.md (incl. "not AI-written")   git.md (PR size, messages)
.ai/skills/
  build-feature/SKILL.md           the loop: plan a small PR → test first → code → composer check → size check → commit
  review-change/SKILL.md           checklist the agent runs on its own diff before committing (incl. style.md smells)
Adapters (only for chosen agents, each a few lines pointing at AGENTS.md / .ai):
  CLAUDE.md (@AGENTS.md import) + .claude/skills → .ai/skills + .claude/settings.json hooks
  .cursor/rules/laravel-standard.mdc (alwaysApply, points to AGENTS.md) + .cursor/hooks.json
  GEMINI.md, .github/copilot-instructions.md (point to AGENTS.md); Codex reads AGENTS.md directly
Checks:
  tests/Arch/StandardTest.php      Pest arch rules (below)
  phpstan.neon                     Larastan level 6 (+ module-boundary rules when the profile has modules)
  pint.json                        laravel preset
  composer.json scripts            "check": pint --test, phpstan, pest --parallel; "pr-size": php artisan engineering:pr-size
  .github/workflows/ci.yml         composer check + engineering:pr-size against the PR base
  .github/pull_request_template.md What / Why / How to test
  .githooks/commit-msg             message format (when chosen)
```

Runtime defaults are set by the package's service provider, not by editing app files. They live in `config('blueprint.strict')`, default true:

> Superseded by call #1 below: the package default is `false`, and the installer writes `true` into the app's config.

- `Model::shouldBeStrict(! app()->isProduction())`, which turns on lazy-loading, silently-discarded-attributes and missing-attribute errors outside production;
- `DB::prohibitDestructiveCommands(app()->isProduction())`;
- `Date::use(CarbonImmutable::class)`.

### 3. The checks

| Check | Catches | Where |
|-------|---------|-------|
| Strict models | N+1 (lazy loading), typo'd attributes, mass-assignment drops | every test run, local dev |
| Arch tests | see the list below | `composer check`, CI |
| Larastan level 6 | type errors, undefined methods | `composer check`, CI |
| Pint | style | `composer check`, CI; the agent hook formats edited files |
| `engineering:pr-size --base=<ref>` | more than 300 counted lines or more than 10 files against the base branch; prints the count, the limit and the files that count | CI; `build-feature` runs it before committing |
| `commit-msg` hook | message format | git |

The arch tests in detail:

- no `dd`/`dump`/`ray`/`var_dump`/`env()` outside `config/`;
- controllers use no `DB` facade and no `Model::query()` chains (they call Actions/Queries/Models through methods);
- `App\Http\Requests` extend `FormRequest`;
- Actions and Jobs are `final`;
- Jobs implement `ShouldQueue`;
- no `Model::unguard()`;
- Pest's `laravel` and `security` presets.

### 4. Agent hooks

- **Claude Code** (`.claude/settings.json`):
  - `PostToolUse` on `Edit|Write` of `*.php` runs `vendor/bin/pint <file>`.
  - `Stop` runs `composer check` only when `git status --porcelain` shows PHP changes. When the check fails, the stop is blocked with the failing output (trimmed to 60 lines). After 3 blocked stops in a row (a counter file in `.claude/`), the hook lets the stop through, and the agent must report the failure.
- **Cursor** (`.cursor/hooks.json`): the same two hooks where its hook events allow it. Where they don't, only the rule and the checks apply.
- **Codex, Gemini, Copilot:** no hooks; the guide tells the agent to run `composer check` and `composer pr-size` before it reports done.

### 5. What happens to today's kit

- `kit/` is rewritten as the source of the files in §2, shipped inside the package. It is published by `engineering:install`, so the project no longer needs a clone of this repository. `bin/leb-install` stays for one release as a wrapper that prints the new command, then is removed.
- The old skills `laravel-engineering` and `leb-generate-crud` merge into the guide:
  - Generator usage becomes a short "optional helpers" section in `structure.md`.
  - Tenancy, features, settings and permissions become topic files written only when that capability is installed.
- The docs bundle (Phase 0 specs copied into projects) is no longer copied. The guide is self-contained; specs stay in this repository for maintainers.

### 6. Tests

Package (Pest):

- the installer writes exactly the files for the chosen agents and frontend;
- re-runs keep edited files and back up on `--force`;
- missing dev packages are refused with nothing written;
- every guide file is within its line ceiling;
- `AGENTS.md` names every topic file;
- the hook scripts give the documented exit codes, including the 3-block escape;
- `engineering:pr-size` counts and excludes as specified (fixture git repository).

`bin/e2e` governance run:

1. Fresh app, install, `composer check` passes.
2. Plant each of these, assert `composer check` fails with the right message, then remove it:
   - a lazy-load;
   - `DB::table` in a controller;
   - a `dd()`;
   - a non-final Action.
3. A 400-line change makes `engineering:pr-size` fail.
4. A bad commit message is rejected by the hook.

## Calls made after the builder check (assistant's, correctable)

1. **Strict runtime is not forced on existing apps.**
   - The package default is `'strict' => false`.
   - The installer writes `'strict' => true` into the app's `config/blueprint.php`.
   - A `composer update` alone changes nothing; `UPGRADE.md` says so.
2. **Default profile stays `modular`** when none is recorded. Governance is installed with every profile. `basic` means "governance only, no modules".
3. **The checks cover module code too.** In the module profiles, the arch rules apply to `App\Modules\*\Http\Controllers`, `…\Requests`, `…\Actions` and `…\Jobs` as well as to `App\Http`. The generators are changed now, as far as needed for their output to pass every installed check, which `bin/e2e` proves. Full alignment with the guide (`->only()`, indexes, eager loading) stays in "Later".
4. **Files the installer did not write** (Laravel Boost, the developer's own) are never replaced. The installer handles them by type:
   - Markdown (`AGENTS.md`, `CLAUDE.md`, `GEMINI.md`, `copilot-instructions.md`): a block marked `<!-- blueprint:start -->`/`<!-- blueprint:end -->` is inserted. A re-run updates only that block.
   - JSON (`.claude/settings.json`, `.cursor/hooks.json`): the hooks are merged at key level. Existing hooks are kept.
   - `composer.json`: scripts are added when missing. An existing `check` script gets an "edit by hand" line.
   - CI: the workflow is written as its own file, `.github/workflows/blueprint.yml`, never into the app's `ci.yml`.
5. **Branch.**
   - Work starts from `fix/audit-hardening-2026-12`, on a new branch `feat/governance`.
   - Task 2's URL/CORS/env writers are ported from `feat/api-auth`.
   - The `user.type` middleware and the auth design are not ported. The auth design is marked "superseded by 2026-12-07-ai-code-governance-design.md".
6. **What the arch tests enforce.**
   - Arch tests stop controllers from depending on `Illuminate\Support\Facades\DB`, `Illuminate\Database\Eloquent\Builder` and `Illuminate\Database\Query\Builder`.
   - "No `Model::query()` chains in controllers" stays a guide rule, with no custom PHPStan rule.
   - Comment and naming smells are guide and review-skill rules only.
7. **Upgrades and old kits.**
   - The installer records a hash of every file it writes in `.ai/manifest.json`. A file whose hash still matches is "unedited" and may be updated. A changed hash means "edited", so the file is kept, or backed up with `--force`.
   - Old kit installs (a `laravel-engineering-blueprint/` bundle, or symlinked `.cursor/skills`) are detected. The installer prints what to delete and deletes nothing.
8. **Phase 0 docs.**
   - `CONSTITUTION.md`, `AI-WORKFLOW.md` and `DOCUMENT-HIERARCHY.md` are amended in place. Their "use the commands, never hand-fill" wording is removed, and they point to `GOVERNANCE.md` and `CODE-STANDARD.md`.
   - `rules.md` and `README.md` follow.
9. **The Stop hook is light, the full check runs before commit.**
   - The Stop hook runs `composer check:dirty`: Pint and Larastan on changed PHP files, plus `pest --dirty`, with a 120 s limit.
   - The full `composer check` and `engineering:pr-size` run in `build-feature` before every commit, and in CI.

## Later (separate projects, in order)

1. Bring generator output fully in line with the guide: `->only()` on routes, indexes from `--fields`, eager-loading in Queries.
2. Queues and workers conventions in depth: Horizon, retries, idempotent jobs.
3. Per-capability topic files (tenancy, permissions) polished to the same standard.

## Left to the builder

- Exact wording of each guide rule and example, within the ceilings and consistent with `docs/CODE-STANDARD.md`.
- Hook script language (bash, or PHP through `php artisan`), and how Cursor's hook events map.
- How `engineering:pr-size` tells generated or boilerplate files apart (path patterns are acceptable).
