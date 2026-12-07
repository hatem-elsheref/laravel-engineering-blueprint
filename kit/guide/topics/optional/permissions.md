# Permissions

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
