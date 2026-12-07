# Routes and controllers

- Register only the routes the feature uses: `Route::apiResource('trips', TripController::class)->only(['index', 'show', 'store']);`.
- Web routes do the same with `Route::resource(...)->only([...])` or `->except([...])`. A controller has no method that no route calls.
- A change that is not create, update or delete gets its own route and invokable controller: `Route::post('trips/{trip}/cancel', CancelTripController::class)->name('trips.cancel');`.
- Nested resources use `->scoped()`, so a booking that belongs to another trip is a 404: `Route::apiResource('trips.bookings', TripBookingController::class)->scoped()->only(['index', 'store', 'show']);`.
- Use route model binding. Never take an `$id` and call `find()`.
- Group shared middleware, prefixes and names with `Route::middleware([...])->prefix(...)->name(...)->group(...)`.
- Authentication middleware sits on the route group, not in each controller.
- Every route has a name. Code builds URLs with `route()`, never with hard-coded paths.
- A controller method takes the request, calls one Action or Query, and returns a Resource, view or redirect. Keep it to a few lines.
- Each state change is one Action. The controller never writes to the database itself.
- Controllers use no `DB` facade, no query builder and no `Model::query()` chains. Lists and searches go through a Query class. `$trip->load([...])` in `show()` is fine.
- Web controllers redirect after a successful POST, with a translated flash message.
- Laravel 11+ base controllers do not include `AuthorizesRequests`. Authorize with a Form Request or `Gate::authorize()`.

```php
// ✅
public function store(StoreBookingRequest $request, Trip $trip, BookTrip $bookTrip): BookingResource
{
    $booking = $bookTrip->handle($trip, $request->user(), $request->validated());

    return new BookingResource($booking);
}

// ❌
public function store(Request $request, $tripId)
{
    $request->validate(['seats' => 'required']);
    $trip = Trip::find($tripId);
    $booking = Booking::create($request->all() + ['trip_id' => $trip->id]);

    return response()->json(['success' => true, 'data' => $booking]);
}
```

Checked by: arch test (controllers do not use `DB`, the Eloquent builder or the query builder).
