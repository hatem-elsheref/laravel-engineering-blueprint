---
name: review-change
description: Use before every commit in this Laravel project, to review your own diff against the standard in .ai/guide. Also use when asked to review a change.
---

# Review a change

Read the whole diff (`git diff` and the untracked files) as a strict reviewer who did not write it. Check every line below. Fix each finding, then run `composer check` again.

## Scope

- [ ] The change has one purpose and does only what the goal needs.
- [ ] No method, route, option, config key or class that nothing uses.
- [ ] `composer pr-size` is within the limits.

## Structure

- [ ] Controllers take the request, call one Action or Query and return a Resource, view or redirect.
- [ ] No `DB`, query builder or `Model::query()` chain in a controller.
- [ ] Actions and Queries are `final`, work through `handle()`, never read the request and never return a response.
- [ ] No repository, interface with one implementation, base class with one child, trait with one user, or forwarding wrapper.
- [ ] Resource routes use `->only([...])`. Every route is named and uses model binding.

## Validation and authorization

- [ ] Every write with input has its own Form Request, with a rule for every field the code reads.
- [ ] Input is read only through `validated()` or `safe()`.
- [ ] Every reachable model has a Policy that denies by default.
- [ ] Hidden records are 404s. Lists are scoped to the user in the Query.
- [ ] Ownership, prices and statuses are set by the server.

## Database and performance

- [ ] Every relation the response or view uses is eager loaded. Counts use `withCount()`.
- [ ] No query inside a loop.
- [ ] Every list is paginated.
- [ ] New `where`, `orderBy`, join and foreign key columns have indexes.
- [ ] Multi-row writes run in a transaction. Racing writes use `lockForUpdate()`.
- [ ] Slow or external work runs in a queued Job with `$tries`, `backoff()` and `$timeout`.
- [ ] Every HTTP call to another service has a timeout and throws on failure.
- [ ] Cached data is forgotten by the Action that changes it.

## Security

- [ ] No input in `whereRaw()`, `selectRaw()` or `orderByRaw()`, and no column name taken from input without `Rule::in([...])`.
- [ ] Every model declares `$fillable`. No `$guarded = []`, no `Model::unguard()`.
- [ ] No secret, token, password or card data in code, tests or logs.
- [ ] Login, registration, password reset, OTP and write endpoints are rate limited.
- [ ] Uploads have type and size rules and go to a private disk. Links that act without a session are signed.

## Responses

- [ ] JSON goes through a Resource that lists its fields and uses `whenLoaded()`.
- [ ] Errors are exceptions with the right status code.
- [ ] Views run no queries and print user data escaped.

## Tests

- [ ] Each endpoint has success, validation, authorization and not-found tests.
- [ ] Each list endpoint has an N+1 guard with at least two records.
- [ ] Tests assert outcomes, use factories, and fake what leaves the app.

## Style smells

Search the diff for each of these. One hit is a finding.

- [ ] A comment that restates the code. A comment says why, only when the code cannot.
- [ ] A docblock that repeats the signature. Keep only generics and array shapes.
- [ ] A generic name: `$data`, `$result`, `$item`, `$info`, `$obj`, `$tmp`, `$q`.
- [ ] A type suffix in a name: `$tripCollection`, `$driverArray`, `$bookingModel`.
- [ ] A class named `Helper`, `Manager`, `Util` or `Processor`.
- [ ] An interface, base class, trait or wrapper without a second user.
- [ ] A defensive check for a case that types, validation or the database already rule out.
- [ ] An emoji in code, comments, messages, commits or docs.
- [ ] Commented-out code, or a `TODO` without an issue link.
- [ ] A `try`/`catch` that only logs and rethrows, or that hides the error.
- [ ] A pattern Laravel already has, rebuilt by hand.
- [ ] A long method, an `else` after `return` or `throw`, or nesting deeper than two levels.
- [ ] A `switch` or `if`/`elseif` chain on one value instead of `match`.
- [ ] A string constant or magic value instead of an enum.
- [ ] A missing type on a parameter, property or return value, or a constructor that assigns properties by hand instead of promoting them.
- [ ] A loop where a collection method reads better.
- [ ] An immutable date changed without assigning the result.
- [ ] A user-facing message not wrapped in `__()`.
- [ ] An unused import, variable, parameter or method.
- [ ] Code that does not match the file around it.

## Commit

- [ ] The subject matches `<type>(<scope>): <summary>`, at most 72 characters, no trailing period.
- [ ] The message is plain and specific. No "This commit...", "enhance", "comprehensive" or "robust".
- [ ] No `.env`, build output or debug call is staged.
