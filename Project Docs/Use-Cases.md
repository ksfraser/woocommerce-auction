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
- **Result:** Shopper understands auction state; bid input defaults to lowest valid next bid.
- **Maps:** BR-003, FR-005.

## UC-003 Registered user places bid (English ascending)
- **Actor:** Logged-in customer
- **Main flow:** User enters bid and submits; system validates amount vs current/max bid and auction state; bid stored; price updates.
- **Alternate:** Guest redirected to login/account; low/invalid bid rejected.
- **Result:** New valid bid recorded.
- **Maps:** BR-002, BR-007, FR-003, FR-004, FR-101.

## UC-004 Auction ends (English)
- **Actor:** System/time-based frontend logic
- **Main flow:** Auction end time passes; product marked/treated as closed; highest valid bid wins if reserve met.
- **Result:** Auction no longer accepts bids; winner determined.
- **Maps:** BR-004, BR-008, FR-007, FR-103.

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

## UC-007 Admin configures increments
- **Actor:** Admin
- **Main flow:** Admin sets increment strategy/values (fixed, percentage, or banded ranges like $1 < 100, $5 >= 100, $20 >= 1000) globally or per product.
- **Result:** Bid validation/calculation enforces configured increments.
- **Maps:** BR-007, FR-101, FR-107.

## UC-008 Dutch auction runs to floor/reserve
- **Actor:** System/Bidders
- **Main flow:** Dutch auction starts at high price and decrements on schedule. Bidders place max bids. When current price drops to a bidder's max bid, first qualifying bidder wins at current price.
- **Alternate:** No max bid meets current price before floor; price hits reserve/floor and auction ends unsold.
- **Result:** Winner at current dropped price, or no winner at floor.
- **Maps:** BR-006, BR-008, BR-009, FR-104.

## UC-009 Bidder sets max/proxy bid
- **Actor:** Logged-in bidder
- **Main flow:** Bidder enters max bid; system places minimum needed bid and auto-increments on competing bids up to max.
- **Result:** Bidder remains leader up to max without manual rebids.
- **Maps:** BR-009, FR-105.

## UC-010 Bidder bids on X of Y units
- **Actor:** Logged-in bidder
- **Main flow:** Seller offers N identical units. Bidder submits max bid and quantity X (<= N). Auction allocates items sequentially to active highest max bidders; bidders drop out after winning X.
- **Result:** Winners receive specific item numbers; total payable = bid price * quantity won.
- **Maps:** BR-010, FR-106.
