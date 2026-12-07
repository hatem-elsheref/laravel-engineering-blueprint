# Governance

Status: approved (2026-12-07). Part of [Phase 0](./PHASE-0.md). Design record: [superpowers/specs/2026-12-07-ai-code-governance-design.md](./superpowers/specs/2026-12-07-ai-code-governance-design.md).

Governance puts one code standard into a Laravel project and keeps every agent to it. It has three parts:

- a guide every agent reads, cut from [CODE-STANDARD.md](./CODE-STANDARD.md);
- checks that fail when the standard is broken;
- agent hooks that make the agent run the checks before it says it is done.

It is installed with every profile. The default install is governance only: tenancy, features, settings, permissions and generators are added only when asked for. `basic` means governance with no modules.

## 1. Install

```bash
composer require best/laravel-engineering-blueprint
php artisan engineering:install
```

The installer never runs Composer. When `larastan/larastan` or `pestphp/pest` is missing (`Composer\InstalledVersions::isInstalled`), it prints the lines below and writes nothing:

```text
Governance needs dev packages. Run: composer require --dev larastan/larastan:^3 pestphp/pest:^4
Nothing was changed.
```

| Question | Flag | Default | Effect |
|----------|------|---------|--------|
| Profile | `--profile=` | recorded, else `modular` | Unchanged; `basic` is governance only |
| Agents | `--agents=claude,cursor,codex,gemini,copilot` | `claude,cursor` | Only the chosen agents' adapters are written |
| Frontend | `--frontend=blade\|api` | `blade` | Writes `views.md` or `api.md`; `api` also writes `config/cors.php` |
| Web origins (API only) | `--web-url=` (repeatable) | none | `config/cors.php` allows those origins; credentials only when they share the API's root domain. None: no origin is allowed |
| Git hooks | `--git-hooks` / `--no-git-hooks` | yes | Writes `.githooks/commit-msg` and runs `git config core.hooksPath .githooks` (asked first: it changes local git config) |

Each question has a flag; questions without a flag are asked in the order above after the profile, git hooks first. The answers are recorded in `.ai/answers.json`, and `-n` uses the recorded answers or the defaults. Unknown agents or frontends, a web URL that is not an absolute `https://` URL (`http://` only for `localhost` and `*.test`) and `--web-url` without `--frontend=api` are refused with the reason and `Nothing was changed.`, before anything is written.

With `--web-url` (repeatable, or comma-separated), the origins go to `CORS_ALLOWED_ORIGINS` in `.env` and the same public origins to `.env.example`, which is committed (a value already there is never replaced: `edit by hand: .env CORS_ALLOWED_ORIGINS (have …, answered …)`), and `config/cors.php` reads them. A host must be plain DNS labels: wildcards and other characters are refused. Credentials are on only when every web host shares its last two labels with the `app.url` host, or its last three under a public suffix such as `co.uk`. An IP address shares only with the same IP, and `localhost` with `localhost`. An existing `config/cors.php` the installer did not write gets an `edit by hand: config/cors.php (…)` line.

With `--frontend=api` and no `--web-url`, `config/cors.php` is written the same way with no allowed origins and credentials off, and `.env` and `.env.example` are left alone; set `CORS_ALLOWED_ORIGINS` when a web frontend needs the API.

Git hooks: `.githooks/commit-msg` is written with mode 755. `git config core.hooksPath .githooks` runs only when the app root holds `.git`; otherwise the installer prints `Not a git repository: run git config core.hooksPath .githooks after git init.` A `core.hooksPath` already set (Husky, for example) is kept, with an `edit by hand:` line. When `.git/hooks` holds any hook that does not end in `.sample`, `core.hooksPath` is not set, because it would turn those hooks off; the installer prints `edit by hand: .git/hooks has hooks; add .githooks/commit-msg to your hook manager`.

The installer prints a line for each file it creates, updates, keeps or cannot touch, and nothing for files that are already up to date. The summary ends with `✓ Governance (agents: <agents>)`.

## 2. Installed files

```text
AGENTS.md                          ≤150 lines: the hard rules and the list of topic files
.ai/
  manifest.json                    sha256 of every file the installer owns
  answers.json                     the install answers, the defaults of the next run
  .stop-blocks                     Stop-hook counter (added to .gitignore)
  guide/                           topic files, each ≤120 lines
    structure.md  naming.md  routes-and-controllers.md  validation-and-authorization.md
    database.md  performance.md  security.md  testing.md  style.md  git.md
    api.md | views.md              by --frontend
    optional/modules.md            profiles with modules
    optional/tenancy.md            tenant-saas
    optional/features-and-settings.md   saas, tenant-saas
    optional/permissions.md        --permissions
  skills/
    build-feature/SKILL.md         plan a small PR, test first, code, composer check, pr-size, commit
    review-change/SKILL.md         checklist over the agent's own diff, including every style.md smell
Adapters, only for the chosen agents:
  claude    CLAUDE.md (@AGENTS.md), .claude/skills/<name> (copies of .ai/skills), .claude/settings.json hooks
  cursor    .cursor/rules/laravel-standard.mdc (alwaysApply), .cursor/hooks.json
  gemini    GEMINI.md
  copilot   .github/copilot-instructions.md
  codex     none (reads AGENTS.md)
Checks:
  tests/Arch/StandardTest.php      Pest arch rules (section 4); phpunit.xml gets an Arch testsuite for tests/Arch
  phpstan.neon                     Larastan level 6, paths [app]; module-boundary rules when the profile has modules
  pint.json                        {"preset": "laravel"}
  composer.json scripts            check, check:dirty, pr-size
  .github/workflows/blueprint.yml  secret scan of the PR's commits, composer audit, front-end build (with
                                   package.json), composer check, engineering:pr-size against the PR base,
                                   and every PR commit message; PHP is the lowest minor composer.json's
                                   require.php allows, at least 8.3
  .github/pull_request_template.md What / Why / How to test
  .githooks/commit-msg             when git hooks are chosen
config/blueprint.php               'strict' => true
config/cors.php                    --frontend=api (origins from CORS_ALLOWED_ORIGINS; none without --web-url)
```

Each skill is at most 100 lines. Every adapter only points to `AGENTS.md` and `.ai/`, so nothing is duplicated.

Commit `.ai/`; only `.ai/.stop-blocks` is ignored. The manifest and the recorded answers are shared, so `-n` and the edit detection work for the whole team.

## 3. Owned and foreign files

Owned files are the ones the installer wrote:

- Each is written with its sha256 recorded in `.ai/manifest.json`.
- A hash match means unedited, so a re-run may update the file.
- A mismatch means edited, so the file is kept and the installer prints `kept (edited): <path>`.
- With `--force`, an edited file is backed up first, to `<path>.bak`, or `<path>.bak.YmdHis` when a `.bak` exists.

Foreign files (Laravel Boost's, or the developer's own) are never replaced:

- Markdown (`AGENTS.md`, `CLAUDE.md`, `GEMINI.md`, `copilot-instructions.md`) gets a block between `<!-- blueprint:start -->` and `<!-- blueprint:end -->`. A re-run replaces only that block. A file with only one marker, or the end before the start, is left alone with `edit by hand: <path> (blueprint markers are incomplete)`.
- JSON hooks (`.claude/settings.json`, `.cursor/hooks.json`) are merged at key level. Existing hooks stay, and a re-run adds no duplicates.
- `composer.json` scripts are added only when missing. Otherwise the installer prints `edit by hand: composer.json scripts.<name>`.
- CI goes to its own `.github/workflows/blueprint.yml`. The app's `ci.yml` is never touched. When the app has a `package.json`, the workflow sets up Node 22 with a cached `~/.npm`, runs `npm ci` (or `npm install` without `package-lock.json`, as in a fresh Laravel app) and `npm run build` before `composer check`, so feature tests that render `@vite` layouts pass. Before that, it scans the PR's commits for secrets with gitleaks (a pinned release, checked against its published SHA-256, with findings redacted) and runs `composer audit`, which fails on a package with a known vulnerability and only reports abandoned ones. The checks after `composer check` (pr-size, commit messages) run even when an earlier step failed, so one push shows every problem.
- `phpunit.xml` gets the `Arch` testsuite added inside `<testsuites>`, in the file's own indentation, once. Without `phpunit.xml` or a single `<testsuites>` block, the installer prints `edit by hand: phpunit.xml (add the tests/Arch testsuite)`.
- `.gitignore` gets `.ai/.stop-blocks` once.
- An app with `phpstan.neon.dist` and no `phpstan.neon` gets `edit by hand: phpstan.neon.dist (…)` instead of a `phpstan.neon` that would override it.
- Any other owned path that already holds a different file is left alone with `exists (not ours): <path>`.

Files from an earlier answer are removed: a guide topic, a `.claude/skills` copy or an adapter file the installer owns that this run no longer writes (after switching `--frontend`, or dropping an agent) is deleted with `removed <path>`. An edited one is kept with `edit by hand: <path> (no longer used)`. When a removed guide topic is still listed in an `AGENTS.md` the installer could not update (edited, or with incomplete markers), it prints `edit by hand: AGENTS.md (lists <path>, which was removed)`. Files the installer does not own are never removed, and neither are `config/cors.php` (removing it would widen CORS) and `.githooks/commit-msg`. The marked block in a foreign markdown file and the merged hooks of an agent you drop stay; remove them by hand.

Old kit installs (a `laravel-engineering-blueprint/` folder, or symlinked `.cursor/skills/leb-*` and `.cursor/skills/laravel-engineering`) are detected. The installer prints `Old kit found: delete <paths>.` and deletes nothing.

## 4. Checks

| Check | Catches | Where |
|-------|---------|-------|
| Strict models | Lazy loading (N+1), attributes missing from the select, attributes dropped by mass assignment | Every test run, local development |
| Arch tests | The rules below | `composer check`, CI |
| Larastan level 6 | Type errors, undefined methods | `composer check`, CI |
| Pint | Style | `composer check`, CI; the agent hook formats each edited file |
| `engineering:pr-size --base=<ref>` | More than 300 counted lines or 10 counted files against the base; prints the count, the limit and the counted files | CI; `build-feature` before each commit |
| `engineering:check [--dirty]` | Pint, Larastan and Pest on the changed files (`--dirty`; Larastan only on those under its configured paths), or `composer check` | Agent Stop hook (`--dirty`) |
| `commit-msg` hook | Message format | git; CI checks every commit of the PR |

`tests/Arch/StandardTest.php`:

- uses Pest's `laravel` and `security` presets. The `laravel` preset skips `App\Modules`, because it expects controllers, requests and models only under `App\Http` and `App\Models`; the rules after it cover module code. Among other rules, the `laravel` preset requires, outside modules:
  - Mailables in `App\Mail` and Jobs in `App\Jobs` to implement `ShouldQueue`;
  - controllers to have no public methods besides `__construct`, `__invoke`, `index`, `show`, `create`, `store`, `edit`, `update`, `destroy` and `middleware`;
  - classes in `App\Http\Requests` to end in `Request` and have `rules()`, controllers to end in `Controller`, policies in `Policy`;
  - `App\Http` classes to be used only in `App\Http` and `App\Providers`, so Actions and Queries never take a Form Request;
  - no `dd`, `ddd`, `dump`, `env`, `exit` or `ray` in `App`;
- forbids `dd`, `dump`, `ray`, `var_dump` and `env()` in all PSR-4 code, modules included. `config/` is not PSR-4 code, so it may call `env()`. `ray` is only caught when the Ray package is installed; without it the call fails anyway;
- stops controllers in `App\Http\Controllers` and in every `App\Modules\<Name>\Controllers` from depending on `Illuminate\Support\Facades\DB`, `Illuminate\Database\Eloquent\Builder` and `Illuminate\Database\Query\Builder`, with one test per namespace;
- requires classes in `App\Http\Requests` and module `Requests` to extend `FormRequest`;
- requires Actions and Jobs in `App` and in every module to be `final`, and Jobs to implement `ShouldQueue`;
- applies two of the `laravel` preset's rules to every module, one test per module: its `Controllers` have no public methods besides the resource methods listed above, and its `Mail` classes implement `ShouldQueue`;
- forbids `unguard(`, `unguarded(` and `$guarded = []` anywhere in `app/` (a plain Pest test over the files, since arch tests can't see static calls). It matches text, so a comment containing these also fails it.

Modules are the folders in `app/Modules`, found when the test file loads; a custom `blueprint.module_path` is not covered. Namespaces that do not exist pass. "No `Model::query()` chains in controllers" and the comment and naming smells are guide and `review-change` rules, not checks.

Composer scripts:

| Script | Runs |
|--------|------|
| `check` | `pint --test`, `phpstan`, `pest --parallel` |
| `check:dirty` | `php artisan engineering:check --dirty`: Pint on the changed PHP files, Larastan on those under its configured paths, then `pest --dirty`, within 120 s |
| `pr-size` | `php artisan engineering:pr-size` |

`engineering:check`:

- `--dirty` runs `vendor/bin/pint --test --dirty`, then `vendor/bin/phpstan analyse --no-progress --memory-limit=1G <changed .php files>`, then `vendor/bin/pest --dirty`.
- Larastan gets only the changed files under the `paths:` of the app's `phpstan.neon`, or of `phpstan.neon.dist` when there is no `phpstan.neon`, or under `app/` when neither lists paths. This is what `composer check` analyses, so a changed Pest test, route or config file is never sent to Larastan. Larastan is skipped when no such file changed.
- Changed files come from `git status --porcelain -z`, untracked files included. They are passed to Larastan after `--`. A renamed file is checked under its new path. Deleted files are never passed on. Paths are relative to the app, so an app inside a larger repository works.
- Without `--dirty` it runs `composer check`.
- The steps run without the variables artisan loaded from `.env`, as `artisan test` does, so `phpunit.xml`'s `<env>` applies to Pest as it does when Pest runs on its own.
- It stops at the first failing step and exits with that step's code. `--dirty` has 120 s in total; the full check has no timeout. Running out prints the step's output so far, then `Check timed out after 120 s.`, and exits 1. A `git` failure prints `git failed: <message>` and exits 1.

`composer check` on an empty app finishes in under 30 s.

## 5. Strict runtime

The service provider sets the runtime defaults from `config('blueprint.strict')`. Nothing in the app's own files is edited.

- The package default is `'strict' => false`, so a `composer update` alone changes nothing in an existing app.
- The installer writes `'strict' => true` into the app's `config/blueprint.php`.
- When strict is on:
  - `Model::shouldBeStrict(! app()->isProduction())`;
  - `DB::prohibitDestructiveCommands(app()->isProduction())`;
  - `Date::use(CarbonImmutable::class)`.

## 6. Agent hooks

The Stop hook is light. The full `composer check` and `composer pr-size` run in `build-feature` before every commit, and in CI.

Claude Code (`.claude/settings.json`):

- The commands run `php "$CLAUDE_PROJECT_DIR"/artisan engineering:hook …`, so they work whatever directory the agent is in.
- `PostToolUse` with matcher `Edit|Write|MultiEdit` runs `engineering:hook format`. It formats the edited file with Pint when it is a `*.php` file inside the project and not under `vendor/`, `node_modules/` or `storage/`, and always exits 0.
- `Stop` runs `engineering:hook stop`:
  - With no PHP changes in `git status --porcelain`, the stop is allowed.
  - Otherwise it runs `engineering:check --dirty` (what `composer check:dirty` runs). When that fails, the stop is blocked (exit 2) with the last 60 lines of output and `Fix these, then finish.` on stderr.
  - After 3 blocked stops in a row, the next stop is let through and the counter in `.ai/.stop-blocks` resets. The hook exits 0 and prints only `{"systemMessage": "Checks still failing after 3 blocked stops. The agent stopped anyway:\n<last 60 lines>"}`, which Claude Code shows to the user. The agent must then report the failure. A passing check also resets the counter.
  - Parallel agent sessions in one checkout share `.ai/.stop-blocks`; there is no lock.
  - The Stop entry has `"timeout": 150`, above the check's 120 s budget.
  - Claude sends `stop_hook_active: false` when a new stop chain starts. The counter is reset first, so blocks from an earlier chain never count.
  - When the 4th stop is let through, a hash of the failing output (timings left out) is kept in `.ai/.stop-blocks` next to the counter. A new chain that fails with the same output is let through at once, with `{"systemMessage": "Checks still failing, as when the agent last stopped after 3 blocked stops. The agent stopped anyway:\n<last 60 lines>"}`, so an unrelated failure does not cost 3 blocked stops on every turn. A different failure is blocked as usual, and a passing check clears the hash.
  - When `git` itself fails, the stop is allowed.
  - When the app cannot boot, `php artisan` exits with an error other than 2 and the hook does not block; the full `composer check` and CI catch it.

Cursor (`.cursor/hooks.json`, version 1, commands `php artisan …`): `afterFileEdit` runs the format hook. `stop` runs `engineering:hook stop --agent=cursor`, which answers with `{"followup_message": "<the same text>"}` instead of blocking, and with `{}` when the stop is allowed, including the 4th failing stop in a row and an identical failure in a new chain (Cursor has no known user-visible field, and `followup_message` would restart the agent). It always exits 0. It checks only when the input `status` is `completed` (or missing); `aborted` and `error` get `{}` at once. `loop_count: 0` starts a new chain, as `stop_hook_active: false` does for Claude. Its `stop` entry also has `"timeout": 150`. The format hook reads `file_path` with `--agent=cursor`, and `tool_input.file_path` for Claude. Pint gets the real path only when it is a `*.php` file inside the project and outside `vendor/`, `node_modules/` and `storage/`; symlinks out of the project are refused.

Codex, Gemini and Copilot have no hooks. The guide tells them to run `composer check` and `composer pr-size` before they report done.

The guide's finish rule, in `AGENTS.md` and `build-feature`: `If checks still fail when you stop, report them to the user with their output.`

## 7. PR size

- One purpose per PR.
- At most 300 changed lines and 10 files against the base branch.
- Not counted: `tests/**`, `*.lock` (with `yarn.lock`), `package-lock.json`, `pnpm-lock.yaml`, `lang/*.json`, `database/migrations/**`, `public/build/**`.
- The base is `--base`, else `origin/main`, else the remote's default branch (`git symbolic-ref --short refs/remotes/origin/HEAD`), else `main`, else `master`. With none of them, it prints `No base found: tried origin/main, origin/HEAD, main and master. Fetch one or pass --base.` and exits 2.
- Committed, uncommitted and untracked changes all count, because the agent runs the check before committing. A rename counts once. A binary file counts as one file with 0 lines.
- An unstaged `mv` counts as a delete plus a new file until it is staged (`git add`).
- Exclusions are `fnmatch` patterns matched against the repo-relative path; `*` also matches `/`, so `tests/**` covers nested paths and `*.lock` matches at any depth.
- Exit codes: 0 within the limits, 1 over a limit, 2 when no base is found, the base ref or its merge base is missing, `git` itself fails, or `--lines`/`--files` is not a positive integer. `--lines` and `--files` override the config.
- Larger work is split into a chain of PRs. CI fails above the limit.

Config, in `config/blueprint.php`:

```php
'pr_size' => [
    'lines' => 300,
    'files' => 10,
    'exclude' => ['tests/**', '*.lock', 'package-lock.json', 'pnpm-lock.yaml', 'lang/*.json', 'database/migrations/**', 'public/build/**'],
],
```

## 8. Commits and PR descriptions

- Subject: `^(feat|fix|refactor|test|docs|chore|perf)(\([a-z0-9-]+\))?: \S.*$`, at most 72 characters, imperative, no trailing period.
- Body: optional, separated from the subject by one blank line, lines at most 72 characters, says why.
- The `commit-msg` hook runs `php artisan engineering:hook commit-msg "$1"`. It ignores `#` lines, everything below git's scissors line (`# ------------------------ >8 ------------------------`) and trailing `Co-Authored-By:` and `Signed-off-by:` trailers, and exits 1 with the errors on stderr.
- Subjects git writes itself pass unchecked: `Merge `, `Revert "`, `fixup! `, `squash! `, `amend! `.
- CI checks the message of every commit in the PR (`git rev-list origin/<base>..<PR head>`, each through `engineering:hook commit-msg`), because team clones and cloud agents may not have the local hook. It fails on the first bad message and prints `Commit <sha> has a bad message.`
- The PR description follows `.github/pull_request_template.md`: `## What`, `## Why`, `## How to test`.

## 9. Guide text rule

Every kit file and [CODE-STANDARD.md](./CODE-STANDARD.md) must not read as AI-written:

- no comments restating code;
- no docblocks repeating signatures;
- no generic names (`$data`, `$result`, `Helper`, `Manager`, `Util`);
- no emojis;
- no filler sentences.

Ceilings: installed `AGENTS.md` at most 150 lines, each `.ai/guide/*.md` at most 120, each skill at most 100.

## 10. Verification

Package tests (Pest) prove that:

- the installer writes exactly the files for the chosen agents and frontend;
- re-runs keep edited files and back them up with `--force`;
- missing dev packages are refused with nothing written;
- every guide file is within its ceiling, and `AGENTS.md` names every topic file;
- the hooks give the documented exit codes, including the 3-block escape;
- `engineering:pr-size` counts and excludes as specified.

`bin/e2e` runs governance on a fresh app: `composer check` passes after install; a planted lazy load, `DB::table` in a controller, `dd()` and non-final Action each fail it; a 400-line change fails `engineering:pr-size`; a bad commit message is rejected. With an uncommitted Pest test that Larastan rejects, `composer check:dirty` passes, and a type error planted in `app/` fails it.
