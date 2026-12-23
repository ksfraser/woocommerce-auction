# Business Requirements

## BR-001 Provide auction product type in WooCommerce
- **Status:** Implemented (original YITH)
- **Need:** Store owners must sell products via auction in WooCommerce.
- **Acceptance:** An "Auction" product type exists; admins can create/edit auction products.

## BR-002 Allow customers to place bids
- **Status:** Implemented (original YITH, English ascending)
- **Need:** Logged-in customers must be able to bid on active auctions.
- **Acceptance:** Valid bid is stored and current price/max bid updates; invalid/low bids are rejected; guest is blocked/redirected.

## BR-003 Show auction state to shoppers
- **Status:** Implemented (original YITH)
- **Need:** Shoppers must see auction timing, current bid, bid history/list as configured.
- **Acceptance:** Product views show auction info; ended auctions show closed state; bid form defaults to the lowest valid next bid (start/current + increment).

## BR-004 Complete auction and allow winner payment
- **Status:** Implemented (original YITH, partial/manual flow)
- **Need:** Winner must be able to purchase won auction.
- **Acceptance:** Winner can pay for won auction; paid order disables pay-now action.

## BR-005 Admin visibility of bids/auctions
- **Status:** Implemented (original YITH)
- **Need:** Admins must review bids and auction settings.
- **Acceptance:** Admin product tab/settings expose auction fields; bid data is queryable.

## BR-006 Auction types (English/Dutch)
- **Status:** Partially implemented (English implemented; Dutch domain engine/model implemented, UI wiring pending)
- **Need:** Seller can run English (ascending) or Dutch (descending) auctions.
- **Acceptance (English):** Highest valid bid wins when auction ends; reserve must be met for a winner.
- **Acceptance (Dutch):** Price starts high and decreases by configured decrement over configured interval; a bidder's max bid wins when current price drops to <= max bid; first bidder at same price wins tie; reserve price is the floor (auction ends unsold/no-winner at floor if no max bid met).

## BR-007 Bid increment controls (admin-configurable)
- **Status:** Partially implemented (banded ranges implemented in legacy admin/DB; fixed/percentage/multiple domain rules implemented)
- **Need:** Seller controls minimum bid progression.
- **Acceptance:** Admin can configure increment strategy per product/global:
  - **Fixed:** next bid must be on start + n*increment grid.
  - **Percentage:** next bid >= current * (1 + pct/100).
  - **Banded/ranged:** increment depends on current price band (e.g. $1 when < 100, $5 when >= 100, $20 when >= 1000).
- **Acceptance:** Bid validation/calculation uses configured increment.

## BR-008 Reserve/starting price controls
- **Status:** Partially implemented
- **Need:** Seller needs starting price and reserve/floor protection.
- **Acceptance:** Starting price is explicit and separate from regular product price. Reserve met when bid >= reserve. For Dutch auctions reserve price acts as floor.

## BR-009 Max bid / proxy bidding
- **Status:** Domain/service artifacts exist; UI wiring pending
- **Need:** Bidder can set a max bid and system auto-bids by increment up to max.
- **Acceptance:** Max bid stored; auto-bid engine places minimum required bid when outbid, never exceeding max; tie/outbid handled deterministically.

## BR-010 Multi-unit auctions (bid on X of Y)
- **Status:** Domain model implemented; UI wiring pending
- **Need:** Seller can auction N identical units; bidders bid max price and max quantity (X of Y).
- **Acceptance:** Bidders may bid on less than total quantity. Items allocated sequentially to active highest max bidders; bidder drops out after winning max quantity; single active bidder pays starting price; each item/winner quantity tracked; zero/negative values rejected.

## BR-011 Maintainable, testable fork
- **Status:** In progress
- **Need:** Changes must be safe to deploy and evolve.
- **Acceptance:** Requirements/docs/RTM exist; domain logic has unit/integration tests mapped to FR/UC; original YITH code minimally touched.
