# Database

Queries:

- Eager load every relation the response or view uses: `Trip::with(['driver:id,name', 'vehicle'])`.
- Count and sum with `withCount('bookings')` and `withSum('payments', 'amount')`, never per row.
- Select only the columns you need on wide or large tables, and keep the keys relations need (`id`, `driver_id`).
- No queries in loops. Load once (`with`, `whereIn`), write once (`insert`, `upsert`, `update` on a query).
- Paginate every list: `paginate()`, or `cursorPaginate()` for large tables and infinite scroll. Never `get()` or `all()` on a table that grows.
- `cursorPaginate()` orders by a unique column: add `id` as the last sort.
- Batch work uses `chunkById()` or `lazyById()`. Never `all()`, and never `chunk()` while updating the rows being read.
- Check presence with `exists()`, not `count() > 0`.
- Change counters with `increment()` and `decrement()`, never read-then-save.
- Wrap an Action that writes more than one row in `DB::transaction()`. A single-row update needs no transaction.
- When two requests can race for the same row (the last seat, a driver assignment, a balance), use `lockForUpdate()` inside the transaction.
- Jobs and events from inside a transaction run after commit: `->afterCommit()`, `ShouldQueueAfterCommit` or `ShouldDispatchAfterCommit`.
- A constraint used in two places becomes a local scope on the model.
- Use `findOrFail()` and `firstOrFail()` when a missing record is a 404.

Models:

- Declare `$fillable`. Casts go in the `casts()` method: enums, `immutable_datetime`, `encrypted`, `hashed`, `AsCollection::class`.
- Relations have return types: `public function driver(): BelongsTo`.
- Store money as integer minor units with a currency code. Never floats.
- Store times in UTC. Convert at display.
- Every model has a factory, with a state for each status (`Trip::factory()->cancelled()`).

Migrations:

- Every `where`, `orderBy` and join column is covered by an index (a composite index counts). Skip low-cardinality flags such as `is_active` on their own.
- Every foreign key gets `->index()` (`foreignIdFor(Driver::class)->index()->constrained()`), unless a composite index already starts with that column. Not every database indexes foreign keys by itself.
- Composite indexes follow the query: equality columns first, the sort column last (`$table->index(['driver_id', 'status', 'pickup_at'])`).
- Business uniqueness is a unique index (one booking per seat per trip). The database is the last guard against duplicates.
- Choose `cascadeOnDelete()`, `nullOnDelete()` or `restrictOnDelete()` on purpose for every foreign key.
- Store enum values in `string` columns with a backed-enum cast, not database `enum` columns.
- Never edit a migration that has run in production. Add a new one, and keep `down()` working.
- Change a large table in steps: add a nullable column, backfill with a queued `chunkById()`, then add the constraint.

```php
// ✅
$trips = Trip::query()
    ->with('driver:id,name')
    ->withCount('bookings')
    ->latest('pickup_at')
    ->latest('id')
    ->cursorPaginate(20);

// ❌
$trips = Trip::all();

foreach ($trips as $trip) {
    $trip->driver_name = $trip->driver->name;
    $trip->seats_taken = $trip->bookings()->count();
}
```

Checked by: strict models. Outside production, lazy loading, filling an attribute that is not fillable, and reading a column that was not selected all throw.
