# Code standard

Status: approved (2026-12-07). Part of [Phase 0](./PHASE-0.md); what gets installed and checked is in [GOVERNANCE.md](./GOVERNANCE.md).

This is the standard every agent and developer follows in a Laravel 12/13 project that installs the package. The installed guide is cut from it: each `##` section becomes the file named in its heading under `.ai/guide/`. Sections marked optional are written only when that capability is installed.

Where a check enforces a rule, the section ends with a `Checked by` line.

---

## Structure (`structure.md`)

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

---

## Naming (`naming.md`)

- Use short, common English words. A junior developer should know what a class does from its name.
- Actions are verb + noun, with no suffix: `BookTrip`, `CancelBooking`, `AssignDriver`.
- Queries say what they return: `ListTrips`, `FindAvailableDrivers`.
- Controllers: `TripController` for a resource, `CancelTripController` for a single `__invoke` action.
- Form Requests: `StoreTripRequest`, `UpdateTripRequest`, `CancelTripRequest`.
- `TripResource`, `TripPolicy`, `TripFactory`, `TripSeeder`, `TripStatus` (enum).
- Events are past tense (`BookingCancelled`). Listeners and Jobs say what they do (`SendTripReceipt`, `ChargeBooking`). Notifications name the news (`BookingConfirmed`).
- Enum cases are PascalCase with lower-case values: `case InProgress = 'in_progress';`.
- Methods are verbs (`cancel()`, `assignTo()`). Boolean methods start with `is`, `has` or `can` (`isCancellable()`).
- Variables say what they hold: `$trip`, `$trips`, `$pickupAt`, `$availableDrivers`. Singular for one, plural for many.
- Never use generic or vague names: `$data`, `$result`, `$item`, `$info`, `$obj`, `$tmp`, `$q`.
- Never use type suffixes in names: `$tripCollection`, `$driverArray`, `$bookingModel`.
- Never call a class `Helper`, `Manager`, `Util` or `Processor`. Name the work it does.
- Tables are plural snake case (`trips`, `driver_documents`). A pivot joins the two singular names alphabetically (`driver_vehicle`).
- Foreign keys are `<model>_id`. Booleans are `is_*` or `has_*`. Moments are `*_at` (`pickup_at`, `cancelled_at`).
- Money columns are `*_amount` (integer minor units) next to a `currency` column.
- URIs are plural kebab case (`/driver-documents`). Route names follow the resource (`trips.index`, `trips.cancel`).
- Config keys are snake case. Translation keys are the English text in `lang/<locale>.json`.
- Test names state the behaviour: `it('refuses a booking when the trip is full')`.

```php
// ✅
$cancelledTrips = $driver->trips()->cancelled()->paginate();

// ❌
$data = $driver->trips()->where('status', 'cancelled')->paginate();
```

---

## Routes and controllers (`routes-and-controllers.md`)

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

---

## Validation and authorization (`validation-and-authorization.md`)

- Every write with input has its own Form Request. A delete with no input authorizes with `Gate::authorize('delete', $trip)`.
- Write rules as arrays (`['required', 'integer', 'min:1']`) so rule objects fit in the same list.
- Every field the code reads has a rule. A field without a rule is not in `validated()`.
- Read input only through `$request->validated()` or `$request->safe()->only([...])`. Never write models from `all()`, `input()` or `except()`.
- With strict mode, a validated field that is not in `$fillable` throws. Pass only the fields the model accepts.
- Prefer Laravel's rules to custom code: `Rule::enum(TripStatus::class)`, `Rule::unique('drivers')->ignore($driver)`, `File::types([...])->max(...)`, `Password::defaults()`, `after:now`.
- Scope `exists` rules to what the user may use: `Rule::exists('vehicles', 'id')->where('driver_id', $this->user()->driver_id)`.
- Derived or normalized input goes in `prepareForValidation()`. Checks across fields go in `after()`. Neither goes in the controller.
- Error messages and attribute names come from lang files.
- Every model a user can reach has a Policy (`TripPolicy`), found by Laravel's naming convention.
- Deny by default: a policy method returns `true` only when a rule grants access. A missing method denies.
- A Form Request's `authorize()` returns the policy's `Illuminate\Auth\Access\Response` (not `Illuminate\Http\Response`): `return Gate::inspect('update', $this->route('trip'));`. Returning the policy's `Response` keeps a `denyAsNotFound()` a 404; `$this->user()->can(...)` returns a bool, which always becomes a 403.
- A record the user may not see is a 404, not a 403: `Response::denyAsNotFound()` in the policy (reached through `Gate::inspect()` or `Gate::authorize()`), or a Query scoped to the user.
- Lists are scoped in the Query (`->whereBelongsTo($user)`). Never filter by owner in PHP after loading.
- Role checks live in policies. No `$user->role === 'admin'` in controllers, Actions or views.
- `Gate::before` only grants a super-admin and returns `null` for everyone else.

```php
// ✅ app/Http/Requests/UpdateTripRequest.php
final class UpdateTripRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('trip'));
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'pickup_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:500'],
            'vehicle_id' => ['required', Rule::exists('vehicles', 'id')->where('driver_id', $this->user()->driver_id)],
        ];
    }
}
```

```php
// ✅
public function cancel(User $user, Booking $booking): bool
{
    return $booking->user()->is($user) && $booking->isCancellable();
}

// ❌
public function cancel(User $user, Booking $booking): bool
{
    return true;
}
```

Checked by: arch test (classes in `Requests` extend `FormRequest`).

---

## Database (`database.md`)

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

---

## Performance (`performance.md`)

- A request does only what its response needs. Slow or external work goes to a queued Job: mail, SMS, push, payments, maps, PDFs, exports.
- Jobs implement `ShouldQueue` and are `final`. Set `$tries`, `backoff()` and `$timeout`.
- Mailables implement `ShouldQueue`, so sending mail never blocks a request.
- Add `ShouldBeUnique` with `uniqueId()` when a duplicate run hurts, like charging a booking twice.
- A job is safe to run twice: it checks the current state before acting.
- Pass models or IDs to a job, not large arrays. `SerializesModels` stores the key and loads the model fresh.
- Limit with job middleware: `RateLimited` for provider quotas, `WithoutOverlapping` for per-record work.
- Jobs that touch money or customers define `failed()` to alert someone or undo the partial work.
- Send queued work to named queues by priority (`->onQueue('payments')`).
- Cache reads that are expensive and read far more often than written: `Cache::remember($key, $ttl, fn () => ...)`.
- Build cache keys in one place, from explicit parts (`"zones.{$zone->id}.fares"`), and always set a TTL.
- The Action that changes cached data forgets its key. A cache with no invalidation path is a bug.
- Never store per-user data under a key shared by all users.
- Use an atomic lock for work only one process may do: `Cache::lock("trips.{$trip->id}.assign", 10)`.
- Every HTTP call to another service sets a timeout and throws on failure: `Http::timeout(5)->get($url)->throw()`.
- Retry only idempotent calls: a GET, or a write sent with the provider's idempotency key (`->retry(3, 200)`). Inside a Job, let `$tries` retry instead.
- Schedule recurring work in `routes/console.php` with `->withoutOverlapping()` and `->onOneServer()`.
- Deploy with `php artisan optimize`. `env()` outside `config/` returns `null` once config is cached.
- Measure before optimizing (Laravel Pulse, the slow query log). Fix the query or index before adding a cache.

```php
// ✅
final class ChargeBooking implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(public Booking $booking) {}

    public function uniqueId(): string
    {
        return (string) $this->booking->id;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(PaymentGateway $gateway): void
    {
        if ($this->booking->isPaid()) {
            return;
        }

        $gateway->charge($this->booking);
    }

    public function failed(Throwable $exception): void
    {
        $this->booking->user->notify(new PaymentFailed($this->booking));
    }
}

// ❌ inside a controller
Http::post('https://payments.example.com/charges', $request->all());
Mail::to($request->user())->send(new BookingConfirmed($booking));
```

Checked by: arch test (Jobs implement `ShouldQueue`; Actions and Jobs are `final`; no `env()` outside `config/`).

---

## API (`api.md`)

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

---

## Views (`views.md`)

- Views display data. They run no queries and hold no business rules. The controller passes everything the view needs, eager loaded.
- Repeated markup becomes a Blade component (`<x-trip-card :trip="$trip" />`). Layouts are components or `@extends`, one per area.
- Print with `{{ }}`. Use `{!! !!}` only for HTML the app itself produced and trusts.
- Every form has `@csrf`, and `@method('PUT')` or `@method('DELETE')` where needed.
- Forms show errors with `@error` and keep input with `old()`.
- Show actions only to users who may run them (`@can('update', $trip)`). The policy still checks the request.
- All text goes through `__()` with English keys. Never build sentences by joining strings.
- Links and form actions use `route()`.
- Lists render `{{ $trips->links() }}` from a paginator.
- Disable a submit button after the first click. The server still guards against a double submit.
- Use logical CSS (`margin-inline-start`, not `margin-left`) so right-to-left languages work.
- Assets go through `@vite`. No inline `<script>` holding business logic.

```blade
{{-- ✅ --}}
<p>{{ $trip->notes }}</p>

{{-- ❌ --}}
<p>{!! $trip->notes !!}</p>
```

---

## Security (`security.md`)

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

---

## Testing (`testing.md`)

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

---

## Style (`style.md`)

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

---

## Git (`git.md`)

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

---

## Modules, optional (`optional/modules.md`)

Applies when the profile has modules (`modular`, `saas`, `tenant-saas`).

- A module lives in `app/Modules/<Name>/` and holds only the folders it needs: `Actions`, `Queries`, `Models`, `Requests`, `Controllers`, `Resources`, `Policies`, `Jobs`, `Events`, `routes/`, `Provider.php`.
- `Provider.php` registers the module's routes. Module-wide middleware goes on its route groups.
- Cross-cutting code with a named reason lives in `app/Shared/` (`Contracts`, `Features`, `Settings`, `Support`).
- A module talks to another only through a contract in `app/Shared/Contracts`, its public Actions or Queries, its Events or its Jobs.
- Never import another module's Controllers, Requests, Models, Services, Policies, Resources or Data.
- No circular dependencies between modules.
- Migrations stay in `database/migrations` (and `database/migrations/tenant`), never inside a module.
- Run `php artisan engineering:architecture` after module changes.
- Optional generators, each output a first draft held to this standard:
  - `make:module Trips --api` creates a module;
  - `make:action Trips CancelTrip --transaction` creates an Action;
  - `make:crud Trips Trip --schema=trips/trip.yaml --api` creates a CRUD slice (`--schema` needs `symfony/yaml`);
  - `make:dto` and `make:service` create Data and Service classes.

Checked by: arch tests cover each module's Controllers, Requests, Actions and Jobs; Larastan includes the module-boundary rules; `engineering:architecture`.

---

## Tenancy, optional (`optional/tenancy.md`)

Applies to the `tenant-saas` profile (`stancl/tenancy` ^3.10, one database per tenant).

- The central database holds only tenants, domains and platform data. Tenant business data lives in the tenant database.
- Tenant migrations go in `database/migrations/tenant`. Central migrations go in `database/migrations`.
- Run `php artisan migrate` for central and `php artisan tenants:migrate` for tenants. Never run tenant migrations on the central database.
- Resolve the tenant from the domain before touching tenant data. Never trust a tenant ID sent by the client.
- Tenant modules answer on tenant domains. Platform modules use `make:module <Name> --central`, and their route names start with `central.`.
- Create tenants only with `php artisan tenant:create <name>`, never from a tenant-facing endpoint.
- Run tenant work in the scheduler with `php artisan tenants:run <command>`.
- Queued jobs carry the tenant. Test tenant switching in jobs and scheduled tasks.
- Tenant cache needs a taggable store: `CACHE_STORE=redis`.
- Tests use `InteractsWithTenancy` (`createTestTenant()`, `tenantUrl()`) and run inside a real test tenant.

---

## Features and settings, optional (`optional/features-and-settings.md`)

Applies to the `saas` and `tenant-saas` profiles.

- Feature keys are constants in `app/Shared/Features/Features.php`, with their defaults in `defaults()`. Never write a feature key as a string elsewhere.
- Read features with `Feature::enabled()`, `Feature::disabled()` and `Feature::ensure()`, which throws when the feature is off.
- Enforce a feature in the backend wherever it can be reached:
  - routes: `feature:<key>` middleware;
  - jobs: `RequireFeature` job middleware;
  - Actions and scheduled tasks: `Feature::ensure()`;
  - views: `@feature` hides the UI only; it is not security.
- App code never changes feature states. Platform admins use `feature:enable`, `feature:disable` and `features:sync`.
- Setting keys are constants in `app/Shared/Settings/Settings.php`, each with `type`, `default`, `editable_by` and, for tenant settings, `ability`.
- Read settings with `Setting::get()`, which returns the declared type.
- `Setting::set()` writes only `editable_by: tenant` settings, through their Gate ability. Platform settings change only with `setting:set`.
- In `saas` tests the features table starts empty. Sync or enable features in `beforeEach`.

---

## Permissions, optional (`optional/permissions.md`)

Applies after `engineering:install --permissions` (`spatie/laravel-permission` ^8; teams mode is not supported).

- Permission names are `<group>.<ability>` (`trips.view`, `trips.update`). The group is the resource URI.
- Groups and roles live only in `app/Shared/Permissions/Permissions.php` (`CentralPermissions` for the tenant-saas central side).
- Never write a permission name as a string elsewhere, and never create permission rows by hand.
- Apply changes with `php artisan permissions:sync`.
- Policies check named permissions and deny by default. A permission no role holds is denied.
- Owned records add `<group>.any`, which widens the user's permissions to every record. Alone it grants nothing.
- A record the user cannot view is a 404, including for its owner without `.view`.
- The super-admin role passes every check through `Gate::before`. Assigning it is the app's job.
- `blueprint.permission_guard` must be the User model's guard.
- Tests use `InteractsWithPermissions`: `grantPermissions()` replaces the user's roles, and `makeSuperAdmin()` adds the role.
