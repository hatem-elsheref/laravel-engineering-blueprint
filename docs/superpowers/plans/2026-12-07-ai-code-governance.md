# AI Code Governance Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `engineering:install` puts one strict coding standard into any Laravel app: a short guide every AI agent reads, checks that fail when the standard is broken, and agent hooks that make the agent run those checks before it says it is done.

**Architecture:**
- The guide and check files live in `kit/` inside the package and are published by `engineering:install` through a small set of writers. The writers are:
  - a hash manifest for files we own;
  - a marked block for foreign Markdown;
  - a key-level merge for foreign JSON and composer scripts.
- Checks that need logic are artisan commands in the package, so they are tested with Pest: `engineering:pr-size`, `engineering:check --dirty` and `engineering:hook`.
- The strict runtime is switched on by the package's service provider, and only when the app's config says so.

**Tech Stack:** PHP ^8.3, Laravel 12/13, Pest 4 (arch), Larastan ^3, Pint, Orchestra Testbench, Symfony Process, bash (bin/e2e).

**Spec:** `docs/superpowers/specs/2026-12-07-ai-code-governance-design.md` (approved). The section "Calls made after the builder check" is binding.

## Global Constraints

- Default install = governance only. Tenancy, features, settings, permissions and generators are never added unless asked for.
- Ceilings:
  - installed `AGENTS.md` ≤ 150 lines;
  - each `.ai/guide/*.md` ≤ 120 lines;
  - each skill ≤ 100 lines.
- PR size defaults: `lines` 300, `files` 10. Not counted: `tests/**`, `*.lock`, `lang/*.json`, `database/migrations/**`. These live in config under `blueprint.pr_size`.
- Commit subject: `^(feat|fix|refactor|test|docs|chore|perf)(\([a-z0-9-]+\))?: \S.*$`, ≤ 72 characters, no trailing period. The body is optional, separated from the subject by one blank line, with lines ≤ 72.
- Strict runtime defaults:
  - The package config default is `'strict' => false`. The installer writes `'strict' => true` into the app config.
  - When strict is on: `Model::shouldBeStrict(! app()->isProduction())`, `DB::prohibitDestructiveCommands(app()->isProduction())`, `Date::use(CarbonImmutable::class)`.
- The installer never runs Composer. If `larastan/larastan` or `pestphp/pest` is missing (`Composer\InstalledVersions::isInstalled`), it refuses with `Governance needs dev packages. Run: composer require --dev larastan/larastan:^3 pestphp/pest:^4` + `Nothing was changed.` and writes nothing.
- Owned files:
  - written with their sha256 recorded in `.ai/manifest.json`;
  - a hash match means unedited, and the file may be updated;
  - a mismatch means edited, and the file is kept (`kept (edited): <path>`);
  - with `--force`, an edited file is backed up first (`<path>.bak`, or `.bak.YmdHis` when one exists).
- Foreign files are never replaced:
  - Markdown gets a `<!-- blueprint:start -->` … `<!-- blueprint:end -->` block;
  - JSON hooks are merged at key level;
  - composer scripts are added only when missing, otherwise `edit by hand: composer.json scripts.<name>`;
  - CI goes to its own `.github/workflows/blueprint.yml`.
- Agents: `claude`, `cursor`, `codex`, `gemini`, `copilot`. Default `claude,cursor`. Only the chosen agents' adapters are written.
- Guide text rule (applies to every kit file and to `docs/CODE-STANDARD.md`). It must not read as AI-written:
  - no comments restating code;
  - no docblocks repeating signatures;
  - no generic names (`$data`, `$result`, `Helper`, `Manager`, `Util`);
  - no emojis;
  - no filler sentences.
- Repo rules: amend `docs/*.md` first; `composer check` green at every commit; `bin/e2e` green at the end; README, docs, kit and site pages match behaviour (DocsSiteTest requires every command and config key on `site/reference.html` and `site/ar/reference.html`).

## Review Focus

1. **A project that already has `AGENTS.md`, `CLAUDE.md` or `.claude/settings.json` from Laravel Boost or by hand.** The install must keep every foreign line and hook, and a second install must not duplicate the block or the hooks. Test in Task 2 (writers) and Task 7 (install twice).
2. **An agent that keeps failing the check.** The Stop hook must let the stop through after 3 blocks in a row, and reset the count after a passing check. Test in Task 5.
3. **`engineering:pr-size` on a branch that also has uncommitted and untracked files.** All of them count, because the agent runs it before committing. Renames count once, and binary files count as one file with 0 lines. Test in Task 4.
4. **A fresh `laravel new` app with Laravel's default `ci.yml`, `phpstan` absent, and `pint.json` absent.** The install writes its own files, leaves `ci.yml` alone, and `composer check` passes. Test in Task 8 (e2e).
5. **Strict mode against generated code.** Generated factories, tests and queries must not trip lazy loading or missing attributes. Test in Task 8 (e2e runs the generated suites with strict on).

---

## File Structure

Package (new unless marked):

| File | Responsibility |
|------|----------------|
| `docs/GOVERNANCE.md`, `docs/CODE-STANDARD.md` | Specs: what is installed and checked, and the standard text the guide is cut from |
| `src/Governance/Agent.php` | Enum of agents with their adapter files |
| `src/Governance/Manifest.php` | `.ai/manifest.json` hashes; owned or edited state |
| `src/Governance/ProjectFiles.php` | Writes owned files under the manifest rules; returns output lines |
| `src/Governance/MarkedBlock.php` | Insert or replace the blueprint block in Markdown |
| `src/Governance/HookMerge.php` | Key-level merge of hook arrays into JSON settings |
| `src/Governance/ComposerScripts.php` | Add missing scripts to `composer.json` |
| `src/Governance/PrSize.php` | Count changed lines and files against a base |
| `src/Governance/CommitMessage.php` | Validate a commit message |
| `src/Governance/StopGate.php` | Stop-hook decision with the 3-block counter |
| `src/Governance/GovernanceAnswers.php` | Validated install answers (agents, frontend, web URLs, git hooks) |
| `src/Governance/GovernanceSetup.php` | Applies the answers; returns output lines |
| `src/Governance/CorsSetup.php` | `config/cors.php` and `CORS_ALLOWED_ORIGINS` for the API frontend |
| `src/Support/EnvFile.php` | Ported from `feat/api-auth` (commit `db7f85b`), unchanged |
| `src/Console/PrSizeCommand.php`, `CheckCommand.php`, `HookCommand.php` | `engineering:pr-size`, `engineering:check`, `engineering:hook` |
| `src/Console/Concerns/AsksGovernance.php` | Install questions and flags |
| `src/Console/InstallCommand.php`, `src/BlueprintServiceProvider.php`, `config/blueprint.php` (modify) | Wiring, strict runtime, config keys |
| `kit/guide/AGENTS.md`, `kit/guide/topics/*.md`, `kit/guide/skills/{build-feature,review-change}/SKILL.md` | Guide source |
| `kit/adapters/…` | `CLAUDE.md`, `GEMINI.md`, `copilot-instructions.md`, `cursor-rule.mdc`, `claude-settings.json`, `cursor-hooks.json` |
| `kit/checks/…` | `StandardTest.php`, `phpstan.neon`, `pint.json`, `blueprint.yml`, `pull_request_template.md`, `commit-msg` |
| `kit/skills/`, `kit/rules/` (delete) | Replaced by the above |
| `bin/leb-install` (modify), `bin/e2e`, `bin/new-app` (modify) | Wrapper, governance e2e run, dev packages |

---

### Task 1: Phase 0 specs (governance and code standard)

**Files:**
- Create: `docs/GOVERNANCE.md`, `docs/CODE-STANDARD.md`
- Modify: `docs/CONSTITUTION.md`, `docs/AI-WORKFLOW.md`, `docs/DOCUMENT-HIERARCHY.md`, `rules.md` (synced header)

- [ ] **Step 1: `docs/GOVERNANCE.md`.** It states:
  - the installed file tree (spec §2, with Calls 4 and 7 applied);
  - the check table (spec §3, with Call 6);
  - the hook behaviour (spec §4, with Call 9);
  - the PR size and commit rules;
  - the manifest and foreign-file rules;
  - the strict runtime (Call 1).
  Every value is copied from the Global Constraints.
- [ ] **Step 2: `docs/CODE-STANDARD.md`.** One section per topic file:
  - structure, naming, routes-and-controllers, validation-and-authorization, database, performance, api, views, security, testing, style, git.
  - Each section is a list of one-line rules. Where a rule is easy to get wrong, it has one short ✅/❌ PHP pair.
  - Required rules (others are the writer's choice, within the guide text rule):
    - routes: `Route::apiResource(...)->only([...])` / `->except()`, never unused methods;
    - controllers: thin, one Action per state change, Form Request for every write, `$request->validated()` only;
    - authorization: a policy per model, deny by default;
    - database:
      - eager load (`with`, `withCount`) and select only the needed columns;
      - an index for every column used in `where`, `orderBy` or a foreign key;
      - paginate every list (`cursorPaginate` for large tables);
      - `chunkById` or `lazyById` for batch work;
      - a transaction around multi-write Actions;
      - no queries in loops;
    - performance:
      - anything slow or external goes to a queued Job (`ShouldQueue`, `$tries`, `backoff()`, `ShouldBeUnique` when duplicates hurt);
      - cache reads with explicit keys and invalidation;
    - API: `JsonResource` for every response, correct status codes, no models returned raw;
    - security:
      - `$fillable`, never `unguard`;
      - no raw SQL with input;
      - rate-limit auth and write endpoints;
      - secrets only in `.env` and read through config;
    - testing: a Pest feature test per endpoint covering success, validation, authorization and not-found, plus an N+1 guard through strict mode;
    - style: the "not AI-written" list from the spec, plus small methods and early returns;
    - git: one purpose per PR, the size limits, the commit format, and the PR template.
- [ ] **Step 3: Amend the three Phase 0 files in place.**
  - Remove "use Artisan only / never hand-fill" and the reading list of package docs.
  - Point to `GOVERNANCE.md` and `CODE-STANDARD.md`.
  - The generators are optional helpers.
  - Update `rules.md`'s synced header the same way.
- [ ] **Step 4:** Run `composer check`. Expected: green (docs only).
- [ ] **Step 5:** Commit: `docs: specify AI code governance and the code standard`.

### Task 2: Project file writers (manifest, marked block, hook merge, composer scripts)

**Files:**
- Create: `src/Governance/Manifest.php`, `ProjectFiles.php`, `MarkedBlock.php`, `HookMerge.php`, `ComposerScripts.php`
- Test: `tests/Unit/Governance/{Manifest,ProjectFiles,MarkedBlock,HookMerge,ComposerScripts}Test.php`

**Interfaces:**
- Produces:
  - `final class Manifest`:
    - `__construct(Filesystem $files, string $root)`, which reads `<root>/.ai/manifest.json`;
    - `owns(string $relative): bool`;
    - `edited(string $relative): bool` (owned, and the file's sha256 no longer matches);
    - `record(string $relative, string $contents): void`;
    - `save(): void`. The JSON is sorted and pretty-printed.
  - `final class ProjectFiles`:
    - `__construct(Filesystem $files, string $root, bool $force)`;
    - `put(string $relative, string $contents): string`. It returns one output line:
      - `created <p>` for a new file;
      - `unchanged <p>` for identical content;
      - `updated <p>` for an owned, unedited file;
      - `kept (edited): <p>` for an edited file without force;
      - `backed up <p> to <bak>, updated <p>` for an edited file with force;
      - `exists (not ours): <p>`, leaving it untouched, for a foreign file.
    - It records every write in the manifest and saves the manifest at the end of each `put`.
  - `final class MarkedBlock`: `static apply(string $markdown, string $block): string`. It replaces the text between `<!-- blueprint:start -->` and `<!-- blueprint:end -->` when present; otherwise it appends `\n\n` and the marked block. An idempotent second run gives the same string.
  - `final class HookMerge`: `static merge(array $settings, array $hooks): array`. For each `hooks.<Event>` list it appends entries whose `command` is not already present. It never removes or reorders.
  - `final class ComposerScripts`: `static add(string $composerJson, array<string, string|list<string>> $scripts): array{0: string, 1: list<string>}`. It returns the new JSON (4-space pretty print, slashes unescaped, matching Composer's own format) and output lines: `added scripts.<n>` or `edit by hand: composer.json scripts.<n>`.

- [ ] **Step 1: Write the failing tests.**
  - `ProjectFiles`: one test per output line above, with a temp root. A second `put` of the same content gives `unchanged`. A manifest written by one instance is read by the next.
  - `MarkedBlock`:
    - `it('appends the block and keeps foreign text')`;
    - `it('replaces only the block on re-run')`;
    - `it('is idempotent')`.
  - `HookMerge`: `it('keeps existing hooks and adds ours once')`, with a Boost-like `.claude/settings.json` fixture that has `permissions` and one `Stop` hook. This covers Review Focus 1.
  - `ComposerScripts`: `it('adds missing scripts and reports an existing different check')`.
- [ ] **Step 2:** Run `vendor/bin/pest tests/Unit/Governance`. Expected: FAIL (classes missing).
- [ ] **Step 3:** Implement the five classes.
- [ ] **Step 4:** Run the tests again, then `composer check`. Expected: PASS and green.
- [ ] **Step 5:** Commit: `feat: governance file writers with manifest and safe merges`.

### Task 3: The guide (kit content)

**Files:**
- Create:
  - `kit/guide/AGENTS.md`;
  - `kit/guide/topics/{structure,naming,routes-and-controllers,validation-and-authorization,database,performance,api,views,security,testing,style,git}.md`;
  - `kit/guide/skills/build-feature/SKILL.md`, `kit/guide/skills/review-change/SKILL.md`;
  - `kit/adapters/{CLAUDE.md,GEMINI.md,copilot-instructions.md,cursor-rule.mdc}`;
  - `kit/guide/topics/optional/{modules,tenancy,features-and-settings,permissions}.md`, cut from today's `kit/skills/*` content, under the same ceilings and the guide text rule.
- Test: `tests/Unit/Kit/GuideTest.php`

**Interfaces:**
- Consumes: `docs/CODE-STANDARD.md` (Task 1). Topic files are cut from it; the guide never contradicts it.
- Produces:
  - `AGENTS.md` placeholders `{{ topics }}` (a list of `.ai/guide/<file>`) and `{{ checks }}` (the commands). Task 7 renders them with `StubRenderer`.
  - Adapters only point to `AGENTS.md` and `.ai/`. `CLAUDE.md` is exactly `@AGENTS.md` plus one line. `cursor-rule.mdc` has `alwaysApply: true`.
  - `build-feature` steps:
    1. restate the goal and split it into PRs within the size limits;
    2. write the failing Pest test;
    3. code, following `.ai/guide`;
    4. `composer check`;
    5. `composer pr-size`;
    6. commit with the format.
  - `review-change` is a checklist over the agent's own diff, including every `style.md` smell.

- [ ] **Step 1: Write the failing test** `GuideTest`:
  - `it('keeps every file under its ceiling')`: 150, 120 and 100 lines;
  - `it('lists every topic file in AGENTS.md')`;
  - `it('has no generic names or emoji in the examples')`: a regex for `\$data\b|\$result\b|Helper|Manager|Util` inside ✅ examples, and for emoji ranges;
  - `it('adapters point to AGENTS.md')`.
- [ ] **Step 2:** Run `vendor/bin/pest tests/Unit/Kit/GuideTest.php`. Expected: FAIL.
- [ ] **Step 3:** Write the files.
- [ ] **Step 4:** Run the tests again. Expected: PASS.
- [ ] **Step 5:** Commit: `feat: the code standard guide and agent adapters`.

### Task 4: `engineering:pr-size`

**Files:**
- Create: `src/Governance/PrSize.php`, `src/Console/PrSizeCommand.php`
- Modify: `config/blueprint.php` (`'pr_size' => ['lines' => 300, 'files' => 10, 'exclude' => ['tests/**', '*.lock', 'lang/*.json', 'database/migrations/**']]`), `src/BlueprintServiceProvider.php`
- Test: `tests/Feature/PrSizeCommandTest.php` (a temp git repository built in the test with `Process`)

**Interfaces:**
- Produces:
  - `final class PrSize`:
    - `__construct(string $root, array $exclude)`;
    - `measure(string $base): array{lines: int, files: list<string>}`.
    - Counted lines are added plus deleted lines from `git diff --numstat -M <merge-base of base and HEAD>`. This diff includes staged and unstaged changes. Untracked files (`git ls-files --others --exclude-standard`) are counted by their line count.
    - Excluded paths use `fnmatch` patterns.
    - A rename counts once, as the new path. A binary file counts as 1 file with 0 lines.
  - `engineering:pr-size {--base=origin/main} {--lines=} {--files=}`:
    - Defaults come from config.
    - Within limits it prints `PR size: <n> lines, <m> files (limit 300 / 10).` and exits 0.
    - Over a limit it prints that line plus `Too large: split this into smaller PRs.` and the counted files, and exits 1.
    - An unknown base prints `Base <ref> not found. Fetch it or pass --base.` and exits 2.

- [ ] **Step 1: Write the failing tests:**
  - within the limits;
  - over the lines limit;
  - over the files limit;
  - excluded paths are not counted;
  - uncommitted and untracked files count (Review Focus 3);
  - a rename counts once (Review Focus 3);
  - a binary file counts with 0 lines (Review Focus 3);
  - an unknown base exits 2.
- [ ] **Step 2:** Run `vendor/bin/pest tests/Feature/PrSizeCommandTest.php`. Expected: FAIL.
- [ ] **Step 3:** Implement. Document the command and the `pr_size` key on both site reference pages.
- [ ] **Step 4:** Run the tests and `composer check`. Expected: PASS and green.
- [ ] **Step 5:** Commit: `feat: engineering:pr-size keeps PRs reviewable`.

### Task 5: Commit message, dirty check and agent hooks

**Files:**
- Create: `src/Governance/CommitMessage.php`, `src/Governance/StopGate.php`, `src/Console/CheckCommand.php`, `src/Console/HookCommand.php`
- Create kit: `kit/adapters/claude-settings.json`, `kit/adapters/cursor-hooks.json`, `kit/checks/commit-msg`
- Test: `tests/Unit/Governance/CommitMessageTest.php`, `tests/Feature/HookCommandTest.php`, `tests/Feature/CheckCommandTest.php`

**Interfaces:**
- Produces:
  - `CommitMessage::errors(string $message): list<string>`. It ignores `#` comment lines and a trailing `Co-Authored-By:` or `Signed-off-by:` trailer, and checks every Global Constraints rule. Messages are plain English, for example `Subject is longer than 72 characters.`
  - `engineering:check {--dirty}`:
    - `--dirty` runs `vendor/bin/pint --test --dirty`, then `vendor/bin/phpstan analyse --no-progress <changed .php files>` (skipped when there are none), then `vendor/bin/pest --dirty`. Changed files come from `git status --porcelain`.
    - Without `--dirty` it runs `composer check`.
    - It stops at the first failure and exits with that step's code.
    - Every step runs through `Process` with a timeout of 120 s for the whole command.
  - `StopGate`:
    - `__construct(string $counterPath)`;
    - `decide(bool $checkPassed): bool`, which returns true when the stop is allowed;
    - Each failure increments the counter. At the 4th failure in a row it returns true and resets. A pass resets.
    - The counter file is `.ai/.stop-blocks`, which the installer adds to `.gitignore`.
  - `engineering:hook {event} {--agent=claude}`, where event is `stop`, `format` or `commit-msg {file?}`:
    - **stop:**
      - With no PHP changes in `git status`, it allows (exit 0).
      - Otherwise it runs `engineering:check --dirty`.
      - Claude: to block, it exits 2 and writes the trimmed failing output (last 60 lines) plus `Fix these, then finish.` to stderr. It honours input JSON `stop_hook_active` together with StopGate.
      - Cursor: it prints `{"followup_message": "<same text>"}` instead.
    - **format:** it reads `tool_input.file_path` (Claude) or `file_path` (Cursor) from stdin JSON and runs `vendor/bin/pint <file>` only for `*.php` inside the project. It always exits 0.
    - **commit-msg:** it exits 1 with the errors when `CommitMessage::errors` is not empty.
  - `claude-settings.json`: hooks `PostToolUse` (matcher `Edit|Write|MultiEdit`) → `php artisan engineering:hook format`, and `Stop` → `php artisan engineering:hook stop`.
  - `cursor-hooks.json`: `afterFileEdit` → format, `stop` → stop `--agent=cursor`, version 1.
  - `commit-msg`: `#!/bin/sh` followed by `exec php artisan engineering:hook commit-msg "$1"`.

- [ ] **Step 1: Write the failing tests:**
  - `CommitMessageTest` dataset:
    - valid: `feat: add trip cancellation`, `fix(api): keep the session locale`;
    - invalid: `Added stuff`, a 73-character subject, a trailing period, a missing blank line before the body, a 73-character body line;
    - trailers are ignored.
  - `HookCommandTest`:
    - stop with no PHP changes → 0;
    - stop with a failing check → 2 and the stderr text. Fake `engineering:check` by binding a command that returns 1.
    - the 4th failure in a row → 0, and the counter resets (Review Focus 2);
    - Cursor output is JSON;
    - format ignores non-PHP and outside-project paths;
    - commit-msg exit codes.
  - `CheckCommandTest`: with no changed PHP files, phpstan is skipped. Assert on the `Process::fake()` recorded commands.
- [ ] **Step 2:** Run `vendor/bin/pest tests/Unit/Governance/CommitMessageTest.php tests/Feature/HookCommandTest.php tests/Feature/CheckCommandTest.php`. Expected: FAIL.
- [ ] **Step 3:** Implement. Document both commands on the site reference pages.
- [ ] **Step 4:** Run the tests and `composer check`. Expected: PASS and green.
- [ ] **Step 5:** Commit: `feat: commit-msg check, dirty check and agent hooks`.

### Task 6: Check files and the strict runtime

**Files:**
- Create kit: `kit/checks/StandardTest.php`, `phpstan.neon`, `pint.json`, `blueprint.yml`, `pull_request_template.md`
- Modify: `config/blueprint.php` (`'strict' => false`), `src/BlueprintServiceProvider.php`
- Test: `tests/Feature/StrictRuntimeTest.php`, `tests/Unit/Kit/ChecksTest.php`

**Interfaces:**
- Produces:
  - `StandardTest.php`: Pest arch tests that `arch()->preset()->laravel()` and `->security()`:
    - `expect(['dd','dump','ray','var_dump'])->not->toBeUsed()`;
    - `env()` is not used outside `config/`, via `expect('env')->not->toBeUsed()->ignoring('config')`;
    - for `App\Http\Controllers` and each module's `App\Modules\<Name>\Controllers` (found with `glob(app_path('Modules/*'))` at test time): not `toUse` `Illuminate\Support\Facades\DB`, `Illuminate\Database\Eloquent\Builder` or `Illuminate\Database\Query\Builder`;
    - `App\Http\Requests` and module `Requests` `toExtend(FormRequest::class)`;
    - `Actions` and `Jobs` are `toBeFinal()`;
    - `Jobs` `toImplement(ShouldQueue::class)`.
    - Namespaces that don't exist pass.
  - `phpstan.neon`: includes Larastan, `level: 6`, `paths: [app]`. When the profile has modules, it adds the include for `vendor/best/laravel-engineering-blueprint/phpstan/blueprint-module-boundaries.neon`, through a `{{ moduleRules }}` placeholder.
  - `pint.json`: `{"preset": "laravel"}`.
  - `blueprint.yml`:
    - on `pull_request`: checkout with `fetch-depth: 0`, set up PHP 8.3, `composer install`, `composer check`, then `php artisan engineering:pr-size --base=origin/${{ github.base_ref }}`;
    - `permissions: contents: read`;
    - a concurrency group.
  - `pull_request_template.md`: `## What`, `## Why`, `## How to test`.
  - Service provider: when `config('blueprint.strict') === true`, apply the three strict calls from the Global Constraints in `boot()`.

- [ ] **Step 1: Write the failing tests:**
  - `StrictRuntimeTest`:
    - `it('does nothing when strict is false')`: lazy loading works;
    - `it('throws on lazy loading when strict is true outside production')`;
    - `it('allows lazy loading in production')`;
    - `it('uses immutable dates when strict')`.
  - `ChecksTest`: `blueprint.yml` parses as YAML (`symfony/yaml`) and runs both commands; `StandardTest.php` passes `php -l`.
- [ ] **Step 2:** Run `vendor/bin/pest tests/Feature/StrictRuntimeTest.php tests/Unit/Kit/ChecksTest.php`. Expected: FAIL.
- [ ] **Step 3:** Implement. Document `strict` on the site reference pages.
- [ ] **Step 4:** Run the tests and `composer check`. Expected: PASS and green.
- [ ] **Step 5:** Commit: `feat: installed checks and the strict runtime`.

### Task 7: `engineering:install` installs governance

**Files:**
- Create: `src/Governance/Agent.php`, `GovernanceAnswers.php`, `GovernanceSetup.php`, `CorsSetup.php`, `src/Console/Concerns/AsksGovernance.php`, `kit/checks/cors.php`
- Port: `src/Support/EnvFile.php` + `tests/Unit/Support/EnvFileTest.php` from `feat/api-auth` (`git show db7f85b:<path>`)
- Modify: `src/Console/InstallCommand.php`
- Test: `tests/Feature/InstallGovernanceTest.php`, plus updates to `tests/Feature/InstallCommandTest.php` for the new output lines

**Interfaces:**
- Consumes: Tasks 2 to 6 (`ProjectFiles`, `MarkedBlock`, `HookMerge`, `ComposerScripts`, and the kit files).
- Produces:
  - `enum Agent: string` with the five cases. `adapters(): array<string, string>` maps a project path to its kit source.
  - `GovernanceAnswers::make(list<string> $agents, string $frontend, list<string> $webUrls, bool $gitHooks): self`:
    - Unknown agents or frontends are refused with `InvalidArgumentException`.
    - URLs follow the https rule (`http` only for localhost or `*.test`), the same rule as in `ApiSetupAnswers::host()` on `feat/api-auth`.
    - `credentials(): bool` is true when every web host shares at least 2 labels with the `config('app.url')` host.
  - `GovernanceSetup::run(GovernanceAnswers $a, Profile $p, bool $force): list<string>` writes:
    - `.ai/guide`, the skills, and the checks through `ProjectFiles`;
      - Topic selection: `api.md` only for frontend `api`, `views.md` only for `blade`. `optional/modules.md` when the profile has modules, `tenancy.md` for tenant-saas, `features-and-settings.md` for saas and tenant-saas, `permissions.md` with `--permissions`.
      - `AGENTS.md`'s `{{ topics }}` lists exactly the files written.
    - `AGENTS.md`, `CLAUDE.md`, `GEMINI.md` and `.github/copilot-instructions.md` through `ProjectFiles`, or through `MarkedBlock` when the file is foreign;
    - `.claude/skills/<n>` copies of `.ai/skills/<n>` for Claude;
    - JSON hooks through `HookMerge`;
    - composer scripts `check`, `check:dirty` (`@php artisan engineering:check --dirty`) and `pr-size`;
    - `.ai/.stop-blocks` added to `.gitignore`;
    - `'strict' => true` in the app config;
    - for frontend `api` with web URLs, `CorsSetup`;
    - `.githooks/commit-msg` (chmod 755) and `git config core.hooksPath .githooks` when chosen and the root is a git repository.
    - Old-kit detection: a `laravel-engineering-blueprint/` folder or symlinked `.cursor/skills/leb-*` prints `Old kit found: delete <paths>.`
  - `InstallCommand`:
    - New options: `--agents=`, `--frontend=`, `--web-url=*`, `--git-hooks`, `--no-git-hooks`. The questions live in the trait.
    - It checks the dev packages first (refusal message from the Global Constraints).
    - `GovernanceSetup` runs after the profile is written, for every profile.
    - The summary adds the line `✓ Governance (agents: claude, cursor)`.

- [ ] **Step 1: Write the failing tests** in `InstallGovernanceTest`. Use the testbench `base_path()`, write the fixtures in `beforeEach`, and remove them in `afterEach`.
  - `it('installs the guide, checks and adapters for the chosen agents only')`;
  - `it('installs governance with the basic profile and nothing else')`: no `app/Modules`, no features or permissions files;
  - `it('keeps a Boost AGENTS.md and settings.json and adds our block and hooks once on two runs')` (Review Focus 1);
  - `it('keeps an edited guide file and backs it up with --force')`;
  - `it('refuses without larastan and writes nothing')`: fake `isInstalled` through a small `DevPackages` seam, a static closure in `GovernanceSetup`;
  - `it('writes cors only for the api frontend with credentials on the same root domain')`;
  - `it('reports an old kit')`.
- [ ] **Step 2:** Run `vendor/bin/pest tests/Feature/InstallGovernanceTest.php`. Expected: FAIL.
- [ ] **Step 3:** Implement, and port `EnvFile` with its test.
- [ ] **Step 4:** Run the tests and `composer check`. Expected: PASS and green. Update the existing install tests only where the new output lines appear.
- [ ] **Step 5:** Commit: `feat: engineering:install installs AI code governance`.

### Task 8: Generators pass the checks; e2e; new-app; old installer

**Files:**
- Modify: `bin/e2e`, `bin/new-app`, `bin/leb-install`, `tests/Unit/NewAppScriptTest.php`, `tests/Feature/InstallerScriptTest.php`, plus any `stubs/*.stub` that the checks reject

- [ ] **Step 1: `bin/new-app` and `bin/e2e`.**
  - `new_app` and `bin/new-app` run `composer require --dev larastan/larastan:^3` before `engineering:install`.
  - Every e2e profile passes `--agents=claude,cursor --no-git-hooks -n` and ends with `composer check` instead of `php artisan test`. This runs Pint, Larastan and the arch tests on generated code, with strict mode on (Review Focus 5).
- [ ] **Step 2: Add `profile_governance` to `bin/e2e`.**
  1. Fresh app, `engineering:install --profile=basic --git-hooks -n`, then `composer check` passes.
  2. Plant each of these in turn. Assert `composer check` exits non-zero and the log contains the named rule, then restore the file:
     - `$user->posts` lazy-loaded inside a test;
     - `DB::table('users')->get()` in a controller;
     - `dd(1)` in a controller;
     - a non-final class in `app/Actions`.
  3. A 400-line file committed on a branch makes `php artisan engineering:pr-size --base=main` exit 1.
  4. `git commit -m "Added stuff"` is rejected.
  5. The default Laravel `ci.yml`, if present, is unchanged (Review Focus 4).
- [ ] **Step 3: Fix the generators.** Run `bin/e2e`. Fix every stub or generator output that fails Pint, Larastan level 6 or the arch tests in the module profiles. Fix the stub, not the check. Note each fix in the commit body.
- [ ] **Step 4: Retire `bin/leb-install`.** It becomes a wrapper that prints `bin/leb-install is replaced by: php artisan engineering:install (see docs/GOVERNANCE.md)` and exits 1. Update `InstallerScriptTest` to match.
- [ ] **Step 5: Verify.** Run `composer check`. Expected: green. Run `bin/e2e` with its exit code captured (not masked by `echo`), and grep the log for `✗`. Expected: exit 0, every profile and governance ✓, no `✗`.
- [ ] **Step 6:** Commit: `feat: governance e2e; generated code passes the installed checks`.

### Task 9: Remove the old kit; README and upgrade notes

**Files:**
- Delete: `kit/skills/`, `kit/rules/`, `kit/tools/` (if only old-kit content)
- Modify: `README.md`, `UPGRADE.md`, `CHANGELOG.md`, `site/*.html` and `site/ar/*.html` pages that describe the kit or `leb-install`, `docs/ENGINEERING-AUDIT.md` (backlog from the spec's "Later"), `AGENTS.md` of this repo (table rows for `kit/`)

- [ ] **Step 1:** Run `grep -rn "leb-install\|kit/skills\|kit/rules\|leb-generate-crud\|laravel-engineering/SKILL" README.md docs site kit rules.md AGENTS.md`. Every hit is rewritten to the new flow or removed.
- [ ] **Step 2: Write the docs.**
  - README: install, the questions, the checks, the hooks and the PR rules, in one short section.
  - UPGRADE: `strict` must be turned on by re-running install; the old kit files to delete; `bin/leb-install` is replaced.
  - CHANGELOG: `### Added`, `### Changed` and `### Removed`.
- [ ] **Step 3: Verify.** Run `composer check`, including DocsSiteTest. Expected: green. Run the step 1 grep again. Expected: no hits outside the CHANGELOG and UPGRADE history.
- [ ] **Step 4:** Commit: `docs: governance replaces the old agent kit`.
