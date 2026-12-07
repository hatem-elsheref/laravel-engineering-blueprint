# Engineering audit — Laravel Engineering Blueprint

**Last audit:** 2026-12-06  
**Scope:** Full repository inspection (package, generators, stubs, tests, CI, kit, docs).  
**Method:** Code and test review; not documentation-only.

Findings are classified **Critical / High / Medium / Low**. Status tags: **Open**, **Partial**, **Addressed** (with pointer).

Authority for fixes: [DOCUMENT-HIERARCHY.md](./DOCUMENT-HIERARCHY.md). This audit does not override Phase 0 specs; it tracks gaps and remediation.

---

## Executive summary

LEB delivers a **coherent modular monolith toolkit** with deny-default policies, schema-driven CRUD (v1–v2), module boundary scanning, PHPStan boundary rules for apps, multi-profile install, and strong Pest coverage (~730+ tests). The three product pillars (Standard, Toolkit, AI code governance) are real, not marketing-only.

**Main risks for production apps:**

1. Generated routes **do not include authentication middleware** — authorization is policy/FormRequest-only until developers add `auth` / `auth:sanctum`.
2. Default **`make:crud` policies deny all abilities** — correct for security, but teams must implement policy, use `--permissions`, or (demo only) `--open-policy`.
3. **Runtime standards** — API envelope helper shipped (opt-in); idempotency HTTP layer shipped; pagination config shipped; MySQL CI and dependency-graph tests remain backlog.
4. **Cross-tenant CRUD regression** was under-tested (addressed in this audit cycle — see tests).

---

## Critical

| ID | Finding | Evidence | Status |
|----|---------|----------|--------|
| C1 | API/web CRUD routes ship without auth middleware | Default unchanged; `blueprint.route_auth` + `make:crud --auth=` | **Partial** — opt-in/config; web routes still manual |
| C2 | Default CRUD unusable until policy/permissions configured | `stubs/policy.stub` (deny all); `test-deny.stub` | **Open** — by design; mitigated by docs and `--permissions` |
| C3 | Cross-tenant read by ID on shared auto-increment keys | Separate DB per tenant; logical isolation | **Addressed** — `TenantCrudEndToEndTest` cross-tenant case |

---

## High

| ID | Finding | Evidence | Status |
|----|---------|----------|--------|
| H1 | `stubs/README.md` misdescribed default policy as “signed-in users allowed” | vs `policy.stub` | **Addressed** |
| H2 | `docs/PRODUCT.md` matrix listed deny-default policy and schema parser as “planned” | Shipped in `src/` | **Addressed** |
| H3 | No first-class specs for validation, DTO, actions, API responses, idempotency, testing | Only `ARCHITECTURE.md` §1.3 + `rules.md` narrative | **Addressed** — new `docs/*` standards (see below) |
| H4 | `README.md` still listed deny-default as “next priority” | vs shipped behavior | **Addressed** |
| H5 | Kit skill claimed “all phases done” without matching open roadmap items | Old kit skill (removed 2026-12-07; the guide in `kit/guide/` replaces it) | **Addressed** |
| H6 | `SCHEMA-DSL.md` backlog footer stale (field rules shipped v2) | [SCHEMA-BACKLOG.md](./SCHEMA-BACKLOG.md) | **Addressed** |
| H7 | E2E runs Laravel ^13 only; CI matrix includes Laravel 12 | `bin/e2e`, `.github/workflows/ci.yml` | **Addressed** — `e2e-laravel-12` CI job runs `bin/e2e --laravel=^12.0` |
| H8 | Package `composer check` PHPStan does not analyze consumer boundary fixtures | `phpstan.neon` paths `src/` | **Open** — fixture tests cover rules |

---

## Medium

| ID | Finding | Evidence | Status |
|----|---------|----------|--------|
| M1 | API uses Laravel default JsonResource shape, not custom envelope | `ApiResponse`, `--api-envelope` | **Partial** — opt-in envelope; default remains JsonResource |
| M2 | List queries hard-code `paginate(15)` | `ListPerPage` + `blueprint.pagination.*` | **Partial** — config + `?per_page=`; cursor style still open |
| M3 | `engineering:architecture` unavailable on `basic` profile | `Modules::profileError()` | **Addressed** — README command table says so |
| M4 | `rules.md` references `TESTING_RULES.md` (missing file) | grep | **Partial** — [TESTING.md](./TESTING.md) replaces for agents |
| M5 | E2E modular profile uses `--permissions --owned`, not default deny path | `bin/e2e` | **Open** — intentional happy path |
| M6 | QUALITY-ROADMAP says PHPStan covers `use` imports | CLI `engineering:architecture` does; PHPStan neon does not | **Addressed** — MODULE-BOUNDARIES states `use` imports are checked by `engineering:architecture` |

---

## Low

| ID | Finding | Evidence | Status |
|----|---------|----------|--------|
| L1 | PHASE-0 has no Artisan command catalog | Commands in README | **Open** |
| L2 | Livewire/Vue in ARCHITECTURE not generated | Phase 0 frontend choice | **Open** — expected |
| L3 | `kit/tools/README.md` placeholder | — | **Addressed** — removed with the old kit (2026-12-07) |
| L4 | Narrative `rules.md` very long; historical Arabic sections | Header points to specs | **Open** |

---

## Verified strengths

| Area | Evidence |
|------|----------|
| Command surface | `BlueprintServiceProvider` registers install, module, dto, action, crud, tenancy, features, settings, permissions, architecture |
| CRUD security modes | Default deny; `--open-policy`; `--permissions`; `--owned` with 404 vs 403 |
| Schema DSL | v1–v3: enums, FKs, indexes, scopes, field rules, casts, defaults, `hasMany` relations |
| Module boundaries | `ModuleBoundaryScanner`, `ModuleBoundaryPolicy`, PHPStan rules `blueprint.moduleBoundary` |
| Tenancy | `TenantSetup`, isolation tests, tenant CRUD e2e, permissions tenancy suite |
| CI | PHP 8.3/8.4 × Laravel 12/13 `composer check`; `bin/e2e` all profiles |
| AI code governance | `engineering:install` writes the guide, checks and hooks ([GOVERNANCE.md](./GOVERNANCE.md)); `engineering:check`, `engineering:hook`, `engineering:pr-size`; `bin/e2e` governance run |

---

## Standard documents (normative runtime)

Added in this audit cycle — short specs aligned with **current** generator output:

| Document | Purpose |
|----------|---------|
| [VALIDATION.md](./VALIDATION.md) | Form Request ownership, Laravel validation features, business vs input rules |
| [DTO.md](./DTO.md) | Data classes, `fromRequest`, immutability |
| [ACTIONS.md](./ACTIONS.md) | One operation per Action, transactions |
| [API-RESPONSES.md](./API-RESPONSES.md) | Current JsonResource behavior + planned envelope |
| [IDEMPOTENCY.md](./IDEMPOTENCY.md) | UI vs HTTP vs DB vs business idempotency |
| [TESTING.md](./TESTING.md) | Pest conventions for generated and hand-written code |

Backlog items that require **new Shared code** remain in [STANDARDS-BACKLOG.md](./STANDARDS-BACKLOG.md).

---

## Open priorities (review 2026-11)

| Priority | Item | Status |
|----------|------|--------|
| High | Idempotency: 409 + cache lock + query fingerprint | **Done** — pair with DB uniqueness for money/stock; **redis** (or lock-capable cache) in production |
| High | Real **MySQL/PostgreSQL** in CI | **Shipped (core)** — `mysql-integration` job; fails CI if MySQL unreachable; `tests/MysqlIntegration/` |
| Medium | Pagination | **Partial** — `ListPerPage`, config, `?per_page=` on generated API index |
| Medium | API envelope | **Opt-in shipped** — project must choose default vs envelope ([API-RESPONSES.md](./API-RESPONSES.md)) |
| Medium | Authentication | **Documented model** — [AUTHENTICATION.md](./AUTHENTICATION.md): opt-in `make:crud`; `bin/new-app` / `engineering:install --secure` for greenfield |
| Medium | Module **dependency graph** Pest tests | **Done** — `ModuleDependencyGraphTest` + fixture graph |
| Medium | Tenant **jobs / schedule** | **Partial** — CRUD + queue connection doc; deeper multi-job tests open ([QUALITY-ROADMAP.md](./QUALITY-ROADMAP.md)) |

## Recommended next steps (priority order)

Full hardening plan (six workstreams, acceptance criteria): **[HARDENING.md](./HARDENING.md)**.

1. Optional **k6** idempotency load (beyond `composer test:stress` pcntl test).
2. Remaining stub matrix rows without dedicated snapshots (see HARDENING §5).
3. Open items from the 2026-12 review (section below).

**Closed in §24 follow-up:** optional idempotency middleware; `route_auth_web` / web CRUD auth; schema v4 (filters, hidden/resource shaping, profiles); [PRODUCTION-DEFAULTS.md](./PRODUCTION-DEFAULTS.md); extra queued-job isolation test.

---

## Review 2026-12 (code-level, three parallel reviews)

Each fix below has a regression test that reproduces the defect.

| ID | Sev. | Finding | Status |
|----|------|---------|--------|
| R12-1 | Critical | Nested CRUD: `show`/`update`/`destroy` crashed (TypeError, 500): un-typed `{order}` was passed into the child argument | **Addressed** — parent bound first; `NestedCrudEndToEndTest` |
| R12-2 | Critical | Nested CRUD: parent FK read from the body (create under / move to any parent); no child-belongs-to-parent check | **Addressed** — FK merged from route in `prepareForValidation()`; `abort_unless(...->is($parent), 404)` |
| R12-3 | High | `--owned` + `--nested-under` silently dropped the parent scope | **Addressed** — refused |
| R12-4 | High | Idempotency key ignored path and method: reused key on `/orders/1/cancel` replayed for `/orders/2/cancel` | **Addressed** — method + path in storage key |
| R12-5 | High | Schema strings pasted into PHP unvalidated (code injection; `enum: ../Models/X` path traversal; duplicate fields → unparsable PHP) | **Addressed** — identifier validation; `EntitySchemaIdentifiersTest` |
| R12-6 | High | Composite primary key: generated update/delete hit every row sharing the first column | **Addressed** — `make:crud` refuses |
| R12-7 | High | Enum file silently overwritten by another entity; rollback could delete a pre-existing file | **Addressed** — identical reuse / refuse; `FileWriter` restores replaced files |
| R12-8 | Medium | The old kit installer script reported success after failed copies; overwrote edited `.mdc` and older `.bak`; installed into non-Laravel folders | **Addressed** — then replaced by `engineering:install` (2026-12-07) |
| R12-9 | Medium | Corrupt `lang/*.json` wiped by `make:crud --web` | **Addressed** |
| R12-10 | Medium | `foreignId` `unique`/`default` chained after `constrained()` (ignored) | **Addressed** |
| R12-11 | Low | `/locale/{x}` open redirect via Referer; `q=0` languages chosen; `feature` middleware without keys allowed all | **Addressed** |
| R12-12 | Medium | `engineering:install --force` twice overwrote the user's backup | **Addressed** |
| R12-13 | High | tenant-saas: `/locale/{code}` is registered without the `tenant` group, so on a tenant domain `ScopeSessionToDomain` sees a central request and answers 403 | **Addressed** — the route initializes tenancy on non-central domains (`InitializeTenancyOnTenantDomains`); unknown domains answer 404 |
| R12-14 | Medium | `ScopeSessionToDomain` answers 403 forever for a session from another site (`SESSION_DOMAIN=.example.com`), even on the login page | **Addressed** — the session is flushed and migrated to a new id; TENANCY.md amended |
| R12-15 | Medium | XHR/fetch from web pages uses `Accept-Language`, ignoring the visitor's chosen language in the session | **Addressed** — `SetLocale` reads the session choice first, then `Accept-Language` for API/JSON |
| R12-16 | Low | `idempotent` before `auth:sanctum` resolves token users as guests; not in middleware priority | **Open** — document order or add priority |
| R12-17 | Low | Octane: `CentralDomainsOnly` sets `URL::defaults` per request and never resets | **Open** |
| R12-18 | Medium | Nested parent FK is always `foreignId` (bigint) even for uuid/ulid parents; `foreignId` fields have no `exists:` rule (500 instead of 422) | **Open** |
| R12-19 | Medium | CI never installs the lowest allowed dependency versions (`--prefer-lowest`) | **Open** |

## Governance backlog (2026-12-07)

Left out of the AI code governance work ([GOVERNANCE.md](./GOVERNANCE.md)); separate projects, in this order:

| ID | Item | Status |
|----|------|--------|
| G1 | Generator output fully in line with the guide: `->only()` on routes, indexes from `--fields`, eager loading in Queries | **Open** |
| G2 | Queues and workers in depth: Horizon, retries, idempotent jobs | **Open** |
| G3 | Per-capability topic files (tenancy, permissions) polished to the same standard as the core guide | **Open** |
| G4 | Split `MakeCrudCommand` (about 1,500 lines) and `TenancySetup` (about 190) into smaller classes with one job each | **Open** |

## Amendment log

| Date | Change |
|------|--------|
| 2026-11-04 | Initial audit; standard docs; doc/stub fixes; cross-tenant CRUD test; provider auth comment |
| 2026-11-04 | Schema v3 (casts, defaults, hasMany); `ApiResponse` + `--api-envelope`; `--auth` / `route_auth`; CI e2e Laravel 12 |
| 2026-11-04 | Schema v4; idempotency middleware; `route_auth_web`; production defaults doc; tenancy queue isolation test |
| 2026-11-04 | Idempotency 409/lock/fingerprint; AUTHENTICATION.md; ListPerPage; [HARDENING.md](./HARDENING.md) phase doc |
| 2026-12-06 | Code-level review: nested CRUD security and crash, idempotency path scoping, schema validation, composite PK refusal, installer/CI hardening (R12-1…R12-12); open items R12-13…R12-19 |
| 2026-12-07 | AI code governance replaces the old agent kit (skills, Cursor rules, installer script); L3 closed; governance backlog G1–G4 |
