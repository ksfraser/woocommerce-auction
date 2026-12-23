# Functional Requirements

## Current / Implemented

### FR-001 Auction product type registration
- **Status:** Implemented
- System registers WooCommerce product type/class for auctions.
- Source: `init.php`, `includes/class.yith-wcact-auction-product.php`, `includes/class.yith-wcact-auction.php`.

### FR-002 Auction admin fields
- **Status:** Implemented (English/banded increments/reserve/start)
- Admin can set auction fields: start/end, starting bid, reserve price, bid increment ranges (banded), use-global toggle.
- Source: `includes/class.yith-wcact-auction-admin.php`, `templates/admin/product-tabs/auction-tab.php`, `includes/class.yith-wcact-bid-increment.php`.

### FR-003 Bid placement (AJAX)
- **Status:** Implemented (English ascending)
- Logged-in user can submit bid; system validates against current/max bid and minimum increment/start rules.
- Guest bid request is redirected/blocked per AJAX handler.
- Source: `includes/class.yith-wcact-auction-ajax.php`, `includes/class.yith-wcact-auction-bids.php`.

### FR-004 Bid persistence
- **Status:** Implemented
- Bids stored in custom DB table `{prefix}yith_wcact_auction` (id,user_id,auction_id,bid,date).
- Table created/updated via DB install routine.
- Source: `includes/class.yith-wcact-auction-db.php`.

### FR-005 Frontend auction display
- **Status:** Implemented
- Frontend shows auction form/info, countdown/end date, bid list.
- Bid input defaults to lowest valid next bid (minimum bid = start/current + increment).
- Source: `includes/class.yith-wcact-auction-frontend.php`, `templates/frontend/*`, `templates/woocommerce/single-product/add-to-cart/auction.php`, `assets/js/frontend.js`.

### FR-006 My Auctions / bid history
- **Status:** Implemented
- User can view their auction/bid-related information.
- Source: `includes/class.yith-wcact-auction-my-auctions.php`, `templates/frontend/list-bids.php`, `templates/frontend/my-account-my-auction.php`.

### FR-007 Auction finish / winner payment
- **Status:** Implemented (partial/manual flow)
- Winner can proceed to pay won auction; cart/checkout flow is adjusted.
- Paid processing/completed order marks auction paid flag.
- Source: `includes/class.yith-wcact-auction-finish-auction.php`.

## Domain-implemented / Wiring pending

### FR-100 Starting price provider
- **Status:** Implemented (domain) / partial wiring
- Explicit starting price separate from product price.
- Code: `src/ksfraser/.../Domain/StartingPriceProvider.php`.
- Tests: `tests/Unit/Domain/StartingPriceProviderTest.php`.

### FR-101 Bid increment strategies
- **Status:** Partially implemented
- Admin-configurable increment behavior; validation/calculation supports:
  - **Banded/ranged (implemented legacy + domain):** increment selected by current price range (e.g. $1 < 100, $5 >= 100, $20 >= 1000). Legacy admin/DB: `YITH_WCACT_Bid_Increment`; domain: `BidIncrementCalculator`.
  - **Fixed grid (domain implemented):** `FixedBidIncrementRule` (start + n*increment).
  - **Percentage (domain implemented):** `PercentageBidIncrementRule` (>= current*(1+pct/100)).
  - **Multiple (domain implemented):** `MultipleBidIncrementRule`.
- Code: `src/ksfraser/.../Domain/BidIncrementCalculator.php`, `BidIncrementRule.php`, `FixedBidIncrementRule.php`, `PercentageBidIncrementRule.php`, `MultipleBidIncrementRule.php`, `includes/class.yith-wcact-bid-increment.php`.
- Tests: unit tests under `tests/Unit/Domain/*BidIncrement*`.

### FR-102 Reserve price enforcement
- **Status:** Partially implemented
- Reserve met when bid >= reserve; no reserve (0) means met.
- Code: `src/ksfraser/.../Domain/ReservePriceValidator.php`.
- Tests: `tests/Unit/Domain/ReservePriceValidatorTest.php`.

### FR-103 English auction outcome
- **Status:** Domain implemented / wiring pending
- English (ascending): highest valid bid wins when ended; winner only when reserve met.
- Code: `src/ksfraser/.../Domain/AuctionOutcomeDeterminer.php`, `AuctionOutcome.php`.
- Tests: `tests/Unit/Domain/AuctionOutcomeDeterminerTest.php`.

### FR-104 Dutch auction (descending) outcome
- **Status:** Domain implemented / wiring pending
- Dutch auction price starts high and decreases by decrement each interval; floor is reserve price.
- A bidder's max bid wins at current price when current price <= max bid (first bidder at same price wins tie).
- If price reaches floor with no qualifying max bid, auction ends unsold (no winner); reserve/floor not met.
- Code: `src/ksfraser/.../Domain/Event/DutchAuction.php`, `DutchBid.php`, `DutchAuctionEngine.php`, `DutchAuctionOutcome.php`; also `DutchAuctionOutcomeDeterminer.php` (lowest-bid reserve-based variant).
- Tests: `tests/Unit/Service/DutchAuctionEngineTest.php`, `tests/Unit/Domain/DutchAuctionOutcomeDeterminerTest.php`.

### FR-105 Max bid / proxy bidding
- **Status:** Domain/service artifacts exist / wiring pending
- Bidder sets max bid; engine auto-bids minimum required increment up to max; no bids above max.
- Code: `includes/services/AutoBiddingEngine.php`, `BidIncrementCalculator.php`, `ProxyBidService.php`, `src/.../Domain/Event/DutchBid.php` (max bid).
- Tests: service/unit tests where present; integration requirements tests cover domain max-bid semantics.

### FR-106 Multi-unit auction (bid on X of Y)
- **Status:** Domain implemented / UI wiring pending
- Auction N identical units; bidder submits max bid and max quantity.
- Items allocated sequentially to active highest max bidders; bidder drops out after max quantity won.
- Single active bidder pays starting price; otherwise winner pays their max bid for item won.
- Tracks item numbers, quantity won, total payable; rejects negative values; ignores zero-quantity bidders.
- Code: `src/ksfraser/.../Domain/MultiItemAuction.php`, `BidderBid.php`, `MultiItemWinner.php`, `MultiItemOutcome.php`.
- Tests: `tests/Unit/Domain/MultiItemAuctionTest.php`.

### FR-107 Admin increment strategy selection
- **Status:** Planned (UI) / domain ready
- Admin selects fixed/percentage/banded strategy and parameters per product or globally.
- Acceptance: selection persisted; validation uses selected strategy.

## Gaps / Notes
- Legacy code has no FR IDs in PHPDoc consistently; new/updated domain code should reference FR/BR/UC.
- Dutch/max-bid/multi-unit domain exists but product/admin/frontend wiring is incomplete.
- Full end-to-end WP/WooCommerce integration tests require WP test harness; domain requirement integration tests run under PHPUnit.
