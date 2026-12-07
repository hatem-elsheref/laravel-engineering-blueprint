# Performance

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
