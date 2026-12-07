# Engineering constitution (agents)

**Authority:** [DOCUMENT-HIERARCHY.md](./DOCUMENT-HIERARCHY.md) — Phase 0 specs win over narrative and stubs when they conflict.

## Read in order

1. [CODE-STANDARD.md](./CODE-STANDARD.md): how code is written. The installed guide (`AGENTS.md`, `.ai/guide/`) is cut from it.
2. [GOVERNANCE.md](./GOVERNANCE.md): what `engineering:install` writes, the checks, the agent hooks, PR size and commit rules.
3. The capability specs only when working on that capability: modules ([MODULE-BOUNDARIES.md](./MODULE-BOUNDARIES.md)), tenancy, features, settings, permissions ([PHASE-0.md](./PHASE-0.md) lists them).

Product model: [PRODUCT.md](./PRODUCT.md). Audit: [ENGINEERING-AUDIT.md](./ENGINEERING-AUDIT.md). Priorities: [ROADMAP.md](./ROADMAP.md).

Long-form discussion: [../rules.md](../rules.md).

## Phase 0 status

Phase 0 is **approved**. Package `best/laravel-engineering-blueprint` implements it. Ongoing work is tracked in roadmaps (generator, enforcement, quality) — not new architecture phases unless amended in PHASE-0.

## Write code to the standard

Agents write the code themselves, following [CODE-STANDARD.md](./CODE-STANDARD.md), and finish only when the checks in [GOVERNANCE.md](./GOVERNANCE.md) pass (`composer check`, `composer pr-size`).

The package generators (`make:module`, `make:action`, `make:crud` and the rest, see [../README.md](../README.md)) are optional helpers. Their output is a first draft held to the same standard.

## Non-negotiables (summary)

- Modular monolith when the profile has modules: `app/Modules/` + `app/Shared/`; cross-module via contracts, public actions, events ([MODULE-BOUNDARIES.md](./MODULE-BOUNDARIES.md)).
- Controllers: HTTP only; business logic in Actions (Services only for shared or external logic).
- Code: [CODE-STANDARD.md](./CODE-STANDARD.md); small PRs and commit format: [GOVERNANCE.md](./GOVERNANCE.md).
- Form Requests for input (Data objects when a shape is shared); Queries for list/read patterns.
- Migrations: global paths only — never inside modules.
- Tenancy: default profile is DB-per-tenant; not the only strategy long-term ([TENANCY-EXTENSIBILITY.md](./TENANCY-EXTENSIBILITY.md)).
- Features/settings: per profile; backend enforcement when disabled.
- Names: [NAMING.md](./NAMING.md).

## Amendments

Record changes in the relevant spec, then sync stubs/tests/README per [DOCUMENT-HIERARCHY.md](./DOCUMENT-HIERARCHY.md).
