# Views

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
