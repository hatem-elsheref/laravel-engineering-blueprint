# Security

- Every model declares `$fillable`. Never `$guarded = []`, never `Model::unguard()`.
- Ownership, prices and statuses come from the server, never from input: set `user_id` through the relation and compute the price in the Action.
- Never put input into raw SQL. `whereRaw()`, `selectRaw()` and `orderByRaw()` take bindings, and column names from input are checked with `Rule::in([...])`.
- Every route is authorized: a Form Request, `Gate::authorize()` or `->can()` on the route.
- Rate-limit login, registration, password reset, OTP and write endpoints: `RateLimiter::for('login', ...)` and `->middleware('throttle:login')`.
- Secrets live only in `.env` and are read through `config()`. Never commit `.env` or put secrets in code, tests or logs.
- Hide sensitive columns with `$hidden`. Cast passwords with `hashed` and personal documents (passport numbers) with `encrypted`.
- Never log tokens, passwords, card data or identity documents.
- Uploaded files are validated by type and size, stored on a private disk, and served through `Storage::temporaryUrl()` or an authorized route.
- CSRF stays on for web routes. Only third-party webhooks are excluded, and they verify the sender's signature.
- Links that act without a session (unsubscribe, receipt download) are signed: `URL::temporarySignedRoute()`.
- Redirect only to named routes or allowed hosts, never to a URL taken from input.
- Run `composer audit` in CI and update packages with known vulnerabilities.

```php
// ✅ in AddDriverDocument::handle(Driver $driver, array $attributes)
$document = $driver->documents()->create($attributes);

// ❌
$document = DriverDocument::create($request->all());
```

```php
// ✅ the Form Request has 'sort' => ['nullable', Rule::in(['pickup_at', 'price_amount'])]
$trips = $listTrips->handle($request->user(), $request->validated('sort') ?? 'pickup_at');

// in ListTrips::handle(User $user, string $sort)
return $user->trips()->orderBy($sort)->latest('id')->cursorPaginate(20);

// ❌
$trips = Trip::query()->orderByRaw($request->input('sort'))->get();
```

Checked by: arch test (no `Model::unguard()`; Pest `security` preset).
