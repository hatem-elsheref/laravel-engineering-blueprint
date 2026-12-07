# Naming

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
