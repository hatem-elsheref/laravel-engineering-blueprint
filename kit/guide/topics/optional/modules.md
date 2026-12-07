# Modules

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
