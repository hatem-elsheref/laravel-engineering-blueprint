# Nested API resources

Child entities that belong to a parent (order lines, invoice items) use **nested** `Route::apiResource` registration.

## Command

```bash
php artisan make:nested-crud Orders Order OrderLine --fields="sku:string,quantity:int"
# or
php artisan make:nested-crud Orders Order OrderLine --schema=orders/order_line.yaml
```

Equivalent to:

```bash
php artisan make:crud Orders OrderLine --api --nested-under=Order ...
```

## Generated behavior

- Adds `{parent_snake}_id` `foreignId` when the schema/`--fields` list does not already include it.
- API routes: `/api/{parents}/{parent}/{{children}}` with route names `api.{parents}.{parent}.{children}.*`.
- Every controller action binds the parent first (`show(Order $order, OrderLine $orderLine)`), so a missing parent is a 404.
- **The parent comes from the URL, never from the body.** The Store and Update requests merge `{parent_snake}_id` from the route in `prepareForValidation()`, so a client cannot create a child under another parent or move it.
- `show`, `update` and `destroy` check `abort_unless($orderLine->order()->is($order), 404)`: a child requested under another parent is "not found". `BelongsTo::is()` compares keys without a query.
- List query scopes rows to the parent from the route.
- The generated Pest test calls `/api/{parents}/{$this->parent->id}/{children}` with children created `->for($this->parent)`.

## Limits

- **API only** — no nested Blade pages in v1.
- Parent CRUD must exist in the same module.
- Not combined with `--owned` yet (refused): the owner and parent scopes would both have to apply.
- A published `request.stub` or `controller.stub` from before nesting lacks `{{ prepareForValidation }}` / `{{ nestedGuard }}`; `--nested-under` refuses it until the stub is updated.
- Composite primary keys are refused by `make:crud` ([SCHEMA-DSL.md](./SCHEMA-DSL.md)).
