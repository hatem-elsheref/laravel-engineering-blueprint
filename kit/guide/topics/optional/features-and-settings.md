# Features and settings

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
