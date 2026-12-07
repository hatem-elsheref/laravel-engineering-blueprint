# Code standard

Every change in this project follows one standard, whoever writes it. Write code the way the Laravel docs and the framework itself do: plain, small, typed and tested. A reviewer must not be able to tell an agent wrote it.

The rules below are the ones broken most often. The topic files in `.ai/guide/` hold the rest, with examples.

## Before you write code

- Read the topic file for every area you will touch. Each one is short.
- Follow the file you are editing: its helpers, its order, its patterns.
- Plan the change as one small PR. Split larger work first.
- Write the failing Pest test first.

## Hard rules

Structure and naming (`structure.md`, `naming.md`):

- The flow is Route, Form Request, Controller, Action or Query, Model, Resource or view. Skip what the operation does not need.
- An Action (`app/Actions/BookTrip.php`) changes state for one use case through `handle()`. A Query (`app/Queries/ListTrips.php`) reads one list. Both are `final`.
- No repositories over Eloquent, no interface with one implementation, no base class with one child, no wrapper that only forwards calls.
- Names say what a thing holds or does: `$cancelledTrips`, `AssignDriver`. Never `$data`, `$result`, `$item`, or a class called `Helper`, `Manager` or `Util`.

Routes and controllers (`routes-and-controllers.md`):

- A controller method takes the request, calls one Action or Query and returns a Resource, view or redirect. A few lines.
- Controllers never touch the database: no `DB`, no query builder, no `Model::query()` chains.
- Register only the routes the feature uses (`->only([...])`). Every route has a name, and URLs come from `route()`.
- Use route model binding. Never take an `$id` and call `find()`.

Validation and authorization (`validation-and-authorization.md`):

- Every write with input has its own Form Request. Read input only through `validated()` or `safe()`, never `all()` or `input()`.
- Every model a user can reach has a Policy. Policies deny by default: a missing method or an unmatched rule is a denial.
- A record the user may not see is a 404, not a 403. Lists are scoped to the user in the Query.
- Role checks live in policies, never in controllers, Actions or views.

Database (`database.md`):

- No N+1: eager load every relation the response uses, and count with `withCount()`. No queries in loops.
- Paginate every list. Never `get()` or `all()` on a table that grows.
- Cover every `where`, `orderBy` and join column with an index (composite indexes count), and index every foreign key.
- Wrap writes to more than one row in `DB::transaction()`. Use `lockForUpdate()` when two requests can race for a row.
- Money is integer minor units with a currency column. Times are stored in UTC.

Performance (`performance.md`):

- Mail, SMS, push, payments, maps, PDFs and exports run in queued Jobs, never in the request.
- Jobs are `final`, set `$tries`, `backoff()` and `$timeout`, and are safe to run twice.
- Every HTTP call to another service sets a timeout and throws on failure.

Responses:

- JSON goes through a Resource that lists its fields. Never return a model or `parent::toArray()`.
- Errors are exceptions with the right status code. Never a 200 with `success: false`.
- Views display data only. They run no queries and hold no business rules.

Security (`security.md`):

- Every model declares `$fillable`. Ownership, prices and statuses are set by the server, never taken from input.
- Never put input into raw SQL. Secrets live in `.env` and are read through `config()`.

Testing (`testing.md`):

- Every endpoint has a Pest feature test for success, validation, authorization and not found.
- Every list endpoint has an N+1 guard that creates at least two records with their relations.
- A bug fix starts with a failing test. Fix the code, never the arch tests in `tests/Arch`.

Style (`style.md`):

- No comments that restate the code, no docblocks that repeat the signature, no emojis, no commented-out code.
- No `try`/`catch` that only logs, and no checks for cases that cannot happen.
- Return early, use `match` and enums, and type every parameter, property and return value.
- Every user-facing message goes through `__()`.

Git (`git.md`):

- One purpose per PR. At most 300 changed lines in 10 files; tests, lock files, `lang/*.json` and migrations are not counted.
- The commit subject is `<type>(<scope>): <summary>`, with type `feat`, `fix`, `refactor`, `test`, `docs`, `chore` or `perf`, at most 72 characters, imperative, no trailing period.
- Write commit messages and PR descriptions like an engineer: plain, specific, short.

## Topic files

Read the file before you touch that area:

{{ topics }}

## Skills

- `.ai/skills/build-feature/SKILL.md`: the loop for every feature or fix.
- `.ai/skills/review-change/SKILL.md`: the checklist for your own diff before each commit.

## Before you say done

Run these and fix every failure:

{{ checks }}

- Never weaken a check to make it pass: not an arch test, `phpstan.neon`, `pint.json` or the PR size limits.
- If a check still fails and you cannot fix it, stop and report the failure with its output.
- Say what you changed and how you tested it, in a few plain sentences.
