# Functional Requirements

## Current (Original YITH)

### FR-001 Auction product type registration
- System registers WooCommerce product type/class for auctions.
- Source: `init.php`, `includes/class.yith-wcact-auction-product.php`, `includes/class.yith-wcact-auction.php`.

### FR-002 Auction admin fields
- Admin can set auction fields (start/end, start price/current bid related meta, etc.) on product.
- Source: `includes/class.yith-wcact-auction-admin.php`, `templates/admin/product-tabs/auction-tab.php`.

### FR-003 Bid placement (AJAX)
- Logged-in user can submit bid; system validates against current/max bid rules.
- Guest bid request is redirected/blocked per AJAX handler.
- Source: `includes/class.yith-wcact-auction-ajax.php`, `includes/class.yith-wcact-auction-bids.php`.

### FR-004 Bid persistence
- Bids stored in custom DB table `{prefix}yith_wcact_auction` (id,user_id,auction_id,bid,date).
- Table created/updated via DB install routine.
- Source: `includes/class.yith-wcact-auction-db.php`.

### FR-005 Frontend auction display
- Frontend shows auction form/info, countdown/end date, bid list.
- Source: `includes/class.yith-wcact-auction-frontend.php`, `templates/frontend/*`, `templates/woocommerce/single-product/add-to-cart/auction.php`.

### FR-006 My Auctions / bid history
- User can view their auction/bid-related information.
- Source: `includes/class.yith-wcact-auction-my-auctions.php`, `templates/frontend/list-bids.php`, `templates/frontend/my-account-my-auction.php`.

### FR-007 Auction finish / winner payment
- Winner can proceed to pay won auction; cart/checkout flow is adjusted.
- Paid processing/completed order marks auction paid flag.
- Source: `includes/class.yith-wcact-auction-finish-auction.php`.

## Planned (ksfraser extensions — not implemented; place under src/ksfraser/Wordpress/Woocommerce/Auction/)

### FR-100 Starting price provider
- Provide explicit starting price separate from product price.

### FR-101 Bid increment ranges/validator/calculator
- Validate/calculate next bid by configured ranges.

### FR-102 Reserve price enforcement
- Determine reserve met/not met and expose messaging.

### FR-103 Entry fee charging/refund
- Charge/refund entry fees per business rules.

### FR-104 Commission calculation
- Compute commission on winning bid.

### FR-105 Post-auction automation/notifications
- Automate winner/order/notification flows.

## Gaps
- No requirement IDs in code/PHPDoc.
- No automated tests mapping FRs to assertions.
- Planned FR-100+ have no code or acceptance tests.
