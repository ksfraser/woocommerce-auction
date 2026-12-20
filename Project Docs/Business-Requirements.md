# Business Requirements

## BR-001 Provide auction product type in WooCommerce
- **Status:** Implemented (original YITH)
- **Need:** Store owners must sell products via auction in WooCommerce.
- **Acceptance:** An "Auction" product type exists; admins can create/edit auction products.

## BR-002 Allow customers to place bids
- **Status:** Implemented (original YITH)
- **Need:** Logged-in customers must be able to bid on active auctions.
- **Acceptance:** Valid bid is stored and current price/max bid updates; invalid/low bids are rejected.

## BR-003 Show auction state to shoppers
- **Status:** Implemented (original YITH)
- **Need:** Shoppers must see auction timing, current bid, bid history/list as configured.
- **Acceptance:** Product/shop views show auction info; ended auctions show closed state.

## BR-004 Complete auction and allow winner payment
- **Status:** Implemented (original YITH, partial/manual flow)
- **Need:** Winner must be able to purchase won auction.
- **Acceptance:** Winner can pay for won auction; paid order disables pay-now action.

## BR-005 Admin visibility of bids/auctions
- **Status:** Implemented (original YITH)
- **Need:** Admins must review bids and auction settings.
- **Acceptance:** Admin product tab/settings expose auction fields; bid data is queryable.

## BR-006 Starting/bid increment/reserve controls
- **Status:** Planned/partially documented (ksfraser extension)
- **Need:** Seller needs starting price, increment rules, and reserve price.
- **Acceptance:** Configurable per product; bid validation honors rules.

## BR-007 Entry fee / commission / post-auction automation
- **Status:** Planned (docs only)
- **Need:** Support monetization and operational automation.
- **Acceptance:** Defined in FRs before implementation; no production code yet.

## BR-008 Maintainable, testable fork
- **Status:** In progress
- **Need:** Changes must be safe to deploy and evolve.
- **Acceptance:** Requirements/docs/RTM exist; new code has unit tests; original YITH code minimally touched.
