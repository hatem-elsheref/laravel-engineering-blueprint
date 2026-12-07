# Git

- One purpose per PR: a feature slice, a fix or a refactor, never two of them.
- A PR changes at most 300 lines in at most 10 files. Not counted: `tests/**`, `*.lock`, `package-lock.json`, `pnpm-lock.yaml`, `lang/*.json`, `database/migrations/**`, `public/build/**`.
- Split larger work into a chain of PRs, each one green on its own: for example the migration and model, then the Action, then the endpoint.
- Run `composer check` and `composer pr-size` before every commit.
- The commit subject is `<type>(<scope>): <summary>`. The scope is optional.
  - Types: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `perf`. The scope is lower-case letters, digits and dashes.
  - The summary is imperative, at most 72 characters for the whole subject, with no trailing period.
- The body is optional. It follows one blank line, says why the change was made, and wraps at 72 characters.
- Never commit `.env`, build output, debug calls or commented-out code.
- The PR description has three parts: `## What`, `## Why`, `## How to test`.
- Write messages the way an engineer would: plain, specific and short. No "This commit...", no "enhance", "comprehensive" or "robust".

```text
✅
fix(bookings): release the seat when the payment fails

The seat stayed held for 15 minutes, so a full trip refused
new bookings while the card was declined.

❌
Updated BookingController.php to enhance the booking functionality.
```

Checked by: `commit-msg` hook and CI for every PR commit, `engineering:pr-size` in CI.
