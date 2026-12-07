# Testing

- Tests use Pest. Each controller has a feature test file.
- Every endpoint has tests for:
  - success, asserting the response and the database;
  - validation, with a dataset of bad inputs and `assertJsonValidationErrors()`;
  - authorization: 401 (API) or a redirect to login (web) for a guest, 403 or 404 for a user without access;
  - not found: 404 for a missing record.
- Every list endpoint has an N+1 guard. Create at least two records with their relations and call it. Strict mode throws on lazy loading, but only when a query returned more than one model.
- Test an Action directly when it holds rules worth testing apart from HTTP (fares, cancellation windows).
- Use `RefreshDatabase` or `LazilyRefreshDatabase`.
- Build records with factories and states, never with raw inserts. Factories fill every required column and relation.
- Fake what leaves the app: `Queue::fake()`, `Mail::fake()`, `Notification::fake()`, `Event::fake([...])`, `Http::fake()` with `Http::preventStrayRequests()`.
- Freeze or move time when a rule depends on it: `$this->freezeTime()`, `$this->travelTo(...)`.
- Assert outcomes (status, JSON, database rows, dispatched jobs), not internal calls. Do not mock Eloquent or the class under test.
- A bug fix starts with a failing test that reproduces the bug.
- Tests are fast: no `sleep()`, no real network.
- The arch tests in `tests/Arch` are part of the standard. Fix the code, never the arch test.

```php
// ✅
it('lists trips without lazy loading', function () {
    $user = User::factory()->create();
    Trip::factory()->count(3)->for($user)->for(Driver::factory())->hasBookings(2)->create();

    $this->actingAs($user)
        ->getJson(route('trips.index'))
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

// ❌ one record never trips the lazy-loading check
it('lists trips', function () {
    Trip::factory()->create();

    $this->getJson('/api/trips')->assertOk();
});
```

```php
it('rejects an invalid seat count', function (mixed $seats) {
    $trip = Trip::factory()->create();

    $this->actingAs(User::factory()->create())
        ->postJson(route('trips.bookings.store', $trip), ['seats' => $seats])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('seats');
})->with([0, -1, 'two', null]);
```

Checked by: Pest in `composer check`; strict models in every test run.
