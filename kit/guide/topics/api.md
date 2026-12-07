# API

- Every response body is a `JsonResource` or a resource collection. Never return a model, a collection of models or `toArray()`.
- A resource lists its fields one by one. Never `parent::toArray($request)`, which exposes every column.
- Relations go through `whenLoaded()` and counts through `whenCounted()`. A resource never runs a query.
- Lists return `TripResource::collection($trips)` from a paginator, so `links` and `meta` come with them.
- Status codes:
  - 200 for a read or update;
  - 201 for a create (automatic when the resource wraps a model created in this request);
  - 204 for a delete (`response()->noContent()`);
  - 401 for a guest (web routes redirect to login instead), 403 for a denied action, 404 for a missing or hidden record;
  - 409 when the current state forbids the change (the trip has already started);
  - 422 for invalid input (automatic from the Form Request);
  - 429 when rate limited.
- Errors are exceptions: `abort(409, __('This trip has already started.'))`, or a domain exception with a `render()` method. Never a 200 with `success: false`.
- Field names are snake case. Dates are ISO 8601 in UTC, which is Laravel's default. Money is integer minor units with the currency code.
- Version the URI (`/api/v1`) once a mobile app depends on it. Breaking changes go to a new version.
- Mobile and SPA clients authenticate with Sanctum. Give tokens only the abilities that client needs.
- Clients send `Accept: application/json`, so validation and errors come back as JSON.
- Writes a client may retry (bookings, payments) rely on a unique index or an idempotency key, so a retry never creates a second record.
- Filter and sort parameters are validated against a fixed list of columns.
- CORS allows only the known web origins.

```php
// ✅
/** @return array<string, mixed> */
public function toArray(Request $request): array
{
    return [
        'id' => $this->id,
        'status' => $this->status,
        'pickup_at' => $this->pickup_at,
        'price_amount' => $this->price_amount,
        'currency' => $this->currency,
        'driver' => DriverResource::make($this->whenLoaded('driver')),
        'bookings_count' => $this->whenCounted('bookings'),
    ];
}

// ❌
public function toArray(Request $request): array
{
    return parent::toArray($request);
}
```
