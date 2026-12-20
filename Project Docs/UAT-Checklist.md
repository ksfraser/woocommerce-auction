# UAT Checklist

## Setup
- [ ] WordPress + WooCommerce active.
- [ ] Plugin activated without fatal errors.
- [ ] Test users: admin, bidder A, bidder B, guest.

## UC-001 Create auction product
- [ ] Create product type Auction.
- [ ] Set start/end/current bid/start price fields.
- [ ] Save and view product.

## UC-002 View auction
- [ ] Auction info visible on product page.
- [ ] Time left/end date shown.
- [ ] Bid history/list shown when bids exist.

## UC-003 Place bid
- [ ] Logged-in bidder can place valid bid.
- [ ] Bid appears in history and current price updates.
- [ ] Lower/equal invalid bid rejected with message.
- [ ] Guest cannot bid and is redirected/blocked appropriately.

## UC-004 Auction end
- [ ] After end time, auction shown as closed.
- [ ] No further bids accepted.

## UC-005 Winner payment
- [ ] Winner sees/can use pay-now flow.
- [ ] Won product added to cart/checkout correctly.
- [ ] Completed/processing order disables pay-now.

## UC-006 Admin review
- [ ] Admin can see bid data for auction.

## Regression
- [ ] Non-auction WooCommerce products unaffected.
- [ ] No PHP warnings/fatals in debug log for core flows.
