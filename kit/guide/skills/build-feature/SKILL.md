---
name: build-feature
description: Use when building a feature, an endpoint or a fix in this Laravel project, before writing any code. Plans small PRs, writes the test first, codes to the standard in .ai/guide, runs the checks and commits.
---

# Build a feature

Follow the steps in order. Do not skip one because the change looks small.

## 1. Restate the goal and split it

- Write the goal in one or two sentences: who does what, and what the app does in return.
- List the files you expect to touch. Read the `.ai/guide/` topic file for each area.
- A PR changes at most 300 lines in at most 10 files. Not counted: `tests/**`, `*.lock`, `package-lock.json`, `pnpm-lock.yaml`, `lang/*.json`, `database/migrations/**`, `public/build/**`.
- When the work is larger, split it into a chain of PRs, each green on its own. A common split:
  1. migration, model, factory and policy;
  2. the Action or Query, with its tests;
  3. the route, Form Request, controller and Resource or view, with the feature tests.
- One purpose per PR: a feature slice, a fix or a refactor, never two of them.
- Work on the first PR only. Name the next ones in your reply.

## 2. Write the failing Pest test

- One feature test file per controller, in `tests/Feature`.
- For each endpoint, cover:
  - success, asserting the response and the database;
  - validation, with a dataset of bad inputs;
  - authorization: a guest, and a user without access (403 or 404);
  - not found: 404 for a missing record.
- A list endpoint gets an N+1 guard: at least two records with their relations.
- A bug fix starts with a test that reproduces the bug.
- Build records with factories and states. Fake mail, queues, notifications and HTTP.
- Run the test and see it fail for the right reason, not a typo or a missing import.

## 3. Write the code

- Follow `.ai/guide`. Start from Laravel's layout and add a folder only when its first class arrives.
- Keep each layer to its job:
  - the Form Request authorizes through the policy and validates;
  - the controller calls one Action or Query and returns a Resource, view or redirect;
  - the Action changes state, in a transaction when it writes more than one row;
  - the Query scopes, eager loads and paginates.
- Add the migration indexes for every new `where`, `orderBy`, join column and foreign key.
- Send slow or external work to a queued Job.
- Write only what the tests and the goal need. No extra methods, routes, options or abstractions.
- Run the test until it passes. Then read your diff once as a reviewer would.

## 4. Run `composer check`

- It runs Pint, Larastan and the full Pest suite, including the arch tests.
- Fix the code until it passes. Never edit an arch test, `phpstan.neon` or `pint.json` to get there.

## 5. Run `composer pr-size`

- It counts committed, uncommitted and untracked changes against the base branch.
- Over the limit: move part of the work to the next PR, then run the checks again.

## 6. Commit

- Run the `review-change` skill on your diff first and fix what it finds.
- Subject: `<type>(<scope>): <summary>`.
  - Types: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `perf`.
  - The scope is optional: lower-case letters, digits and dashes.
  - Imperative, at most 72 characters, no trailing period.
- The body is optional. Leave one blank line after the subject, say why the change was made, and wrap at 72 characters.
- Stage only the files of this change. Never commit `.env`, build output or debug calls.

```text
feat(bookings): let riders cancel a booking before pickup

Riders had to call support to cancel, which kept seats held
until an agent freed them.
```

## 7. Report

- Say what changed, how you tested it, and which PRs come next.
- If checks still fail when you stop, report them to the user with their output.
