# Non-Functional Requirements

## NFR-001 Compatibility
- WordPress/WooCommerce plugin runtime (legacy codebase uses WP/WC APIs).
- PHP 7.3+ minimum per local project docs; avoid PHP8-only syntax in new code unless repo standard is raised.
- DB via WordPress `$wpdb`.

## NFR-002 Security
- Sanitize/validate request input (`$_POST`, `$_REQUEST`).
- Capability/nonce checks for admin/AJAX actions where applicable.
- Escape output in templates.
- No secrets in repo.

## NFR-003 Maintainability
- Do not mass-modify original YITH classes; add ksfraser extensions via hooks/DI-friendly classes.
- PSR-4 layout: `src/ksfraser/Wordpress/` generic, `src/ksfraser/Wordpress/Woocommerce/` generic WC, `src/ksfraser/Wordpress/Woocommerce/Auction/` module-specific.
- SRP classes; no god classes/methods for new work.
- PHPDoc on new public methods.

## NFR-004 Testability
- New logic in pure PHP classes where possible; WP/WC dependencies injected/adapted (interfaces in Domain, adapters in Integration).
- PHPUnit tests for new code; TDD for behavior changes.
- Target 100% coverage for new ksfraser code; establish baseline tests for touched YITH flows.

## NFR-005 Observability / Errors
- Fail safely on invalid bids/state.
- Use exceptions for new domain errors; map to user-facing WC notices at boundary.

## NFR-006 Performance
- Bid queries indexed appropriately (existing schema uses bigint/id primary key); avoid N+1 in admin lists where touched.

## NFR-007 Documentation
- Keep `Project Docs/` and RTM updated with changes.
- Record deviations in `AGENTS.local.md`.
