# Tenancy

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
