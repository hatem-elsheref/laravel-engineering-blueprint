# Validation and authorization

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
