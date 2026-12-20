# Use Cases

## UC-001 Admin creates auction product
- **Actor:** Admin
- **Precondition:** WooCommerce active.
- **Main flow:** Admin creates product, selects Auction type, sets auction fields, saves.
- **Result:** Auction product purchasable via bids.
- **Maps:** BR-001, FR-001, FR-002.

## UC-002 Shopper views auction
- **Actor:** Shopper
- **Main flow:** Shopper opens auction product/listing; sees current bid, time left/end, bid form/history.
- **Result:** Shopper understands auction state.
- **Maps:** BR-003, FR-005.

## UC-003 Registered user places bid
- **Actor:** Logged-in customer
- **Main flow:** User enters bid and submits; system validates amount vs current/max bid and auction state; bid stored; price updates.
- **Alternate:** Guest redirected to login/account; low/invalid bid rejected.
- **Result:** New valid bid recorded.
- **Maps:** BR-002, FR-003, FR-004.

## UC-004 Auction ends
- **Actor:** System/time-based frontend logic
- **Main flow:** Auction end time passes; product marked/treated as closed; winner determined from max bid.
- **Result:** Auction no longer accepts bids.
- **Maps:** BR-004, FR-005, FR-007.

## UC-005 Winner pays for won auction
- **Actor:** Winning bidder
- **Main flow:** Winner uses pay-now flow; product added to cart with auction data; checkout completes.
- **Result:** Order created/paid; pay-now disabled.
- **Maps:** BR-004, FR-007.

## UC-006 Admin reviews bids
- **Actor:** Admin
- **Main flow:** Admin views bids/list in product/admin screens.
- **Result:** Admin can audit bidding.
- **Maps:** BR-005, FR-002, FR-004.

## UC-100 Configure bid increment/reserve/starting price (planned)
- **Actor:** Admin
- **Maps:** BR-006, FR-100..FR-102.

## UC-101 Charge entry fee / commission (planned)
- **Actor:** System/Admin
- **Maps:** BR-007, FR-103..FR-104.
