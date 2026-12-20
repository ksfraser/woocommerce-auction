# Requirements Traceability Matrix (RTM)

| Req ID | Type | Requirement | Code (current/planned) | Test | UAT | Status |
|---|---|---|---|---|---|---|
| BR-001 | BR | Auction product type in WooCommerce | `init.php`, `includes/class.yith-wcact-auction.php`, `includes/class.yith-wcact-auction-product.php` | none | UAT UC-001 | Implemented, untested |
| BR-002 | BR | Customers place bids | `includes/class.yith-wcact-auction-ajax.php`, `includes/class.yith-wcact-auction-bids.php` | none | UAT UC-003 | Implemented, untested |
| BR-003 | BR | Show auction state | `includes/class.yith-wcact-auction-frontend.php`, `templates/frontend/*` | none | UAT UC-002 | Implemented, untested |
| BR-004 | BR | Winner can pay | `includes/class.yith-wcact-auction-finish-auction.php` | none | UAT UC-005 | Implemented, untested |
| BR-005 | BR | Admin bid/auction visibility | `includes/class.yith-wcact-auction-admin.php`, `includes/class.yith-wcact-auction-my-auctions.php` | none | UAT UC-006 | Implemented, untested |
| BR-006 | BR | Starting/increment/reserve controls | planned `src/ksfraser/Wordpress/Woocommerce/Auction/*` | none | UAT UC-100 | Planned |
| BR-007 | BR | Entry fee/commission/automation | planned `src/ksfraser/Wordpress/Woocommerce/Auction/*` | none | UAT UC-101 | Planned |
| BR-008 | BR | Maintainable/testable fork | `Project Docs/*`, `AGENTS*.md`, planned `src/` PSR-4 scaffold | none | N/A | In progress |
| FR-001 | FR | Register auction product type | `init.php`, `includes/class.yith-wcact-auction.php` | none | UC-001 | Implemented, untested |
| FR-002 | FR | Admin auction fields | `includes/class.yith-wcact-auction-admin.php` | none | UC-001 | Implemented, untested |
| FR-003 | FR | AJAX bid placement/validation | `includes/class.yith-wcact-auction-ajax.php` | none | UC-003 | Implemented, untested |
| FR-004 | FR | Bid DB persistence | `includes/class.yith-wcact-auction-db.php`, `includes/class.yith-wcact-auction-bids.php` | none | UC-003 | Implemented, untested |
| FR-005 | FR | Frontend display/countdown | `includes/class.yith-wcact-auction-frontend.php` | none | UC-002 | Implemented, untested |
| FR-006 | FR | My auctions/bid history | `includes/class.yith-wcact-auction-my-auctions.php` | none | UC-006 | Implemented, untested |
| FR-007 | FR | Finish/winner payment flow | `includes/class.yith-wcact-auction-finish-auction.php` | none | UC-005 | Implemented, untested |
| FR-100 | FR | Starting price provider | `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/StartingPriceProvider.php` | `tests/Unit/Domain/StartingPriceProviderTest.php` | UC-100 | Implemented, tested |
| FR-101 | FR | Bid increment rules | `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/BidIncrementCalculator.php` | `tests/Unit/Domain/BidIncrementCalculatorTest.php` | UC-100 | Implemented, tested |
| FR-102 | FR | Reserve price enforcement | `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/ReservePriceValidator.php` | `tests/Unit/Domain/ReservePriceValidatorTest.php` | UC-100 | Implemented, tested |
| FR-103 | FR | Entry fees | `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/EntryFeeCalculator.php` | `tests/Unit/Domain/EntryFeeCalculatorTest.php` | UC-101 | Implemented, tested |
| FR-104 | FR | Commission | `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/Commission/` | `tests/Unit/Domain/CommissionCalculatorTest.php` | UC-101 | Implemented, tested |
| FR-105 | FR | Post-auction automation/notifications | `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/AuctionOutcome.php`, `.../AuctionOutcomeDeterminer.php` | `tests/Unit/Domain/AuctionOutcomeDeterminerTest.php` | UC-101 | Implemented, tested |

## Coverage summary
- Requirements with code: 18 (12 legacy YITH untested + 6 new ksfraser tested)
- Requirements with automated tests: 6 (FR-100, FR-101, FR-102, FR-103, FR-104, FR-105)
- Requirements planned only: 0
- **Overall automated coverage: 33% of requirements (6/18) with passing tests**
