# Structure

- Start from Laravel's own layout. Add a folder when its first class arrives, never before.
- Each class has one job:

| Class | Folder | Job |
|-------|--------|-----|
| Controller | `app/Http/Controllers` | Take the request, call one Action or Query, return a response |
| Form Request | `app/Http/Requests` | Authorize and validate one write |
| Action | `app/Actions` | Change state for one use case, through `handle()` |
| Query | `app/Queries` | One list or search read, through `handle()` |
| Model | `app/Models` | Columns, casts, relations, scopes |
| Resource | `app/Http/Resources` | The JSON shape of one model |
| Policy | `app/Policies` | Who may do what to one model |
| Job | `app/Jobs` | Slow or external work, on the queue |
| Event, Listener | `app/Events`, `app/Listeners` | Announce what happened; react to it elsewhere |
| Enum | `app/Enums` | A fixed set of values, backed by `string` or `int` |
| Data | `app/Data` | A typed input shape used by more than one Action, `final readonly` |

- The flow is Route → Form Request → Controller → Action or Query → Model → Resource or view. Skip any layer the operation does not need.
- Actions and Jobs are `final`. Other classes are `final` unless something extends them.
- An Action takes typed arguments (models, enums, `array $attributes` from `validated()`, a Data object) and returns a model, a value or nothing. It never reads the request and never returns a response.
- An Action may call another Action when one use case contains another. It never calls a controller.
- A class in `app/Services` exists only for an external system (payment provider, maps API, SMS) or for logic that two Actions already share.
- An interface exists only when there are two implementations today, for example two payment providers.
- No repositories over Eloquent. The model, its relations and its scopes are the data layer.
- No base class with one child, no trait with one user, no wrapper that only forwards calls.
- Side effects other parts care about are events (`TripCompleted`), so the Action does not know who listens.
- One class per file. Delete code that nothing calls.

Optional helpers: when the project uses the package generators (`make:action`, `make:crud` and the rest), their output is a first draft. Remove what the feature does not use, then hold it to this standard.

```php
// ✅ app/Actions/CancelBooking.php
final class CancelBooking
{
    public function handle(Booking $booking): Booking
    {
        $booking->update([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        BookingCancelled::dispatch($booking);

        return $booking;
    }
}

// ✅ app/Queries/ListTrips.php
final class ListTrips
{
    /** @return CursorPaginator<int, Trip> */
    public function handle(User $user, string $sort): CursorPaginator
    {
        return $user->trips()
            ->with('driver:id,name')
            ->orderBy($sort)
            ->latest('id')
            ->cursorPaginate(20);
    }
}

// ❌
class BookingService
{
    public function __construct(private BookingRepositoryInterface $repository) {}

    public function cancel(Request $request, $id)
    {
        $booking = $this->repository->find($id);
        $booking->status = 'cancelled';
        $booking->save();

        return response()->json(['message' => 'Booking cancelled']);
    }
}
```
