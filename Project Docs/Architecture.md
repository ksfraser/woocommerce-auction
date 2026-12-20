# Architecture

## Current (as-is)

WordPress/WooCommerce plugin using singleton-style classes registered via hooks.

### Entry points
- `init.php` — constants, dependency checks, loads plugin framework, bootstraps `YITH_Auctions()`.

### Core classes (`includes/`) — original YITH (leave in place until replaced)
- `YITH_Auctions` — orchestrator; requires classes, instantiates admin/frontend/product/ajax/bids objects.
- `YITH_WCACT_Auction_Admin` — product metabox/tab, admin hooks/assets.
- `YITH_WCACT_Auction_Frontend` — product/shop display, countdown, bid form hooks.
- `YITH_WCACT_Auction_Ajax` — bid submission AJAX endpoint.
- `YITH_WCACT_Bids` — bid CRUD/read (wpdb).
- `YITH_WCACT_DB` — table creation/version option.
- `YITH_Auction_Finish_Auction` — winner checkout/pay-now flow.
- `YITH_WCACT_Auction_My_Auctions` — my auctions endpoint/data.
- `YITH_WCACT_Auction_Product` / WC product integration.

### Templates
- Admin: `templates/admin/`
- Frontend: `templates/frontend/`, `templates/woocommerce/`

## Constraints / Decisions
- Original YITH code is third-party legacy; keep changes minimal.
- New behavior goes in PSR-4 `src/` (not `includes/ksfraser/`).
- Follow AGENTS: SRP, DI, tests, requirement traceability.
- "Our additions" must be working and tested before replacing legacy YITH code.

## Target (PSR-4)

Composer autoload (planned):
- `ksfraser\\Wordpress\\` -> `src/ksfraser/Wordpress/` (generic WP, reusable)
- `ksfraser\\Wordpress\\Woocommerce\\` -> `src/ksfraser/Wordpress/Woocommerce/` (generic WC, reusable)
- `ksfraser\\Wordpress\\Woocommerce\\Auction\\` -> `src/ksfraser/Wordpress/Woocommerce/Auction/` (this module)

```
src/
  ksfraser/
    Wordpress/                         # reusable WP base (hooks, admin pages, settings, notices)
      Woocommerce/                     # reusable WC base (product types, cart/checkout adapters)
        Auction/                       # this plugin
          Domain/                      # bid rules, reserve, increment, winner selection (pure PHP)
          Integration/                 # WP/WC adapters/hooks wiring
          Persistence/                 # bid/auction repositories (wpdb adapter)
          Support/                     # clock, validators, ids
tests/
  Unit/
  Integration/
```

### Rules for refactor
- No business-rule duplication in templates/AJAX handlers.
- Wrap `$wpdb`, `WC()->cart`, `get_current_user_id()`, time behind interfaces for unit tests.
- Add PHPUnit + bootstrap; prefer ksfraser Packagist packages (HTML/db/common/etc.) where they fit.
- Any unavoidable edit to YITH class: 1-line hook/dispatch, documented with `@modified-by ksfraser`.
- TDD for new/changed behavior; map tests to RTM.

## Known gaps
- No namespaced src/autoload yet.
- No test suite.
- Legacy YITH code tightly coupled to globals/WP/WC functions.
- Existing docs (README/CODE_ORGANIZATION/TEST_COVERAGE_PLAN) overstate implemented features; reconcile as features land.
