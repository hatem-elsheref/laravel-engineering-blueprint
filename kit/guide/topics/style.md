# Style

Code must not look AI-written:

- No comments that restate the code. A comment says why, when the code cannot.
- No docblocks that repeat the signature. A docblock adds only what types cannot say: generics and array shapes for Larastan (`@return list<int>`).
- No generic names: `$data`, `$result`, `Helper`, `Manager`, `Util`.
- No interface, base class, trait or wrapper without a second user.
- No defensive checks for cases that cannot happen. Trust types, validation and the database constraints.
- No emojis in code, comments, messages, commits or docs.
- No commented-out code and no `TODO` without an issue link.
- No `try`/`catch` that only logs and rethrows, or that hides the error. Let Laravel's handler report it.
- Use Laravel's vocabulary and helpers the way its docs do. Do not invent a pattern Laravel already has.

Shape:

- Methods are small and do one thing. Split when a method needs a comment to explain its parts.
- Return early. No `else` after a `return` or `throw`.
- Keep nesting to two levels.
- Use `match` instead of `switch` or long `if`/`elseif` chains on one value.
- Use enums instead of string constants and magic values.
- Type every parameter, property and return value. Use constructor property promotion.
- Dates are immutable (`CarbonImmutable`): `$date->addDay()` returns a new date, so assign it.
- Use collection methods when they read better than a loop.
- Follow the file you are editing: the same helpers or facades, the same order, the same patterns.
- Every user-facing message goes through `__()`.
- Leave no unused imports, variables, parameters or methods.

```php
// ✅
public function isCancellable(): bool
{
    return $this->pickup_at->isAfter(now()->addDay());
}

// ❌
/**
 * Check if the trip is cancellable.
 *
 * @return bool
 */
public function isCancellable(): bool
{
    // Check if pickup is more than 24 hours away
    if ($this->pickup_at->isAfter(now()->addHours(24))) {
        return true;
    } else {
        return false;
    }
}
```

Checked by: Pint (`laravel` preset), Larastan level 6, arch test (no `dd`, `dump`, `ray` or `var_dump`).
