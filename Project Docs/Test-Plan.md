# Test Plan

## Scope
Covers current auction behavior and future ksfraser extensions.

## Current state
- No PHPUnit config/tests present.
- `TEST_COVERAGE_PLAN.md` is aspirational and references packages/files not present in this repo.

## Strategy

### 1. Unit tests (new code, required)
- Pure PHP domain classes under `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/`.
- Mock WP/WC/DB via interfaces.
- Cases: starting price, increment ranges, reserve met/not met, bid validation, winner selection, fee/commission math.

### 2. Integration tests (adapter layer)
- WP/WC integration with test doubles/WP test harness where available.
- Verify hooks registered, meta saved/read, AJAX handler responses, cart/checkout flow decisions.

### 3. UAT / manual
- See `UAT-Checklist.md` for admin/shopper flows.

## Minimum acceptance for new work
- Failing test first (TDD) for behavior change.
- PHPUnit green.
- `php -l` on changed PHP files.
- RTM updated (requirement -> code -> test).

## Commands (to be wired)
- `composer install`
- `vendor/bin/phpunit`
- `php -l init.php includes/**/*.php` (or project lint script)

## Risks
- Legacy YITH code tightly coupled to globals/WP functions.
- No existing autoload/test bootstrap.
- Packagist/base WP plugin packages mentioned by user may reduce boilerplate but need selection/integration.
