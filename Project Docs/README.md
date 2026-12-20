# Project Docs

Index for `woocommerce-auction` (YITH Auctions for WooCommerce fork).

## Status (2026-12-14)

- Original YITH auction plugin code is present and unchanged by this pass.
- Our additions so far are documentation/planning only (see git history).
- No PHPUnit suite, no executable UAT automation, and no requirement traceability tags exist in code yet.
- This means **100% requirements coverage by code** and **100% code coverage by unit tests** are **not met / not verifiable**.

## Documents

- `Business-Requirements.md` — business goals and scope.
- `Functional-Requirements.md` — functional behavior (current + planned).
- `Non-Functional-Requirements.md` — quality/security/compatibility constraints.
- `Use-Cases.md` — actor/use-case flows.
- `Architecture.md` — current structure and refactor target.
- `Test-Plan.md` — test strategy and gaps.
- `UAT-Checklist.md` — manual acceptance checklist.
- `RTM.md` — requirements traceability matrix (seed).

## Conventions

- Follow `/AGENTS.md` and `AGENTS_ARCH.md` (symlinked from `/home/kevin/Documents`).
- Keep project-specific/local notes in `AGENTS.local.md`.
- New/changed code we add should be SRP/SOLID, DI-friendly, and covered by tests mapped in RTM.
- Original YITH code should be left alone unless a minimal integration hook is required; prefer new `includes/ksfraser/` classes.
