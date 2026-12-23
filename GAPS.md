# GAPS Analysis — WooCommerce Auction Codebase Review

**Date**: Wed Dec 23 2026  
**Purpose**: Identify missing @babok tags, missing tests, and logic constructs requiring multiple tests.  
**Status**: Do NOT edit source files yet — coordination doc for Big Pickle and team.  
**Scope**: `src/`, `includes/`, `tests/`, `Project Docs/` (RTM, requirements)

---

## 1. EXECUTIVE SUMMARY

| Area | Finding |
|------|---------|
| **@babok tags** | Only `ksfraser/Wordpress/Woocommerce/Auction/**` domain + service files and legacy `includes/class.yith-wcact-*.php` have @babok tags. All `src/Yith\Auctions\**` files (AutoBidService, ProxyBiddingEngine, SealedBidService, AuctionStateManager, EntryFeePaymentService, CommissionCalculator, RefundSchedulerService, all repositories, all traits, all exceptions, all migrations, all integrations, queue, value objects, contracts) are MISSING @babok tags entirely. |
| **@babok on methods** | Even in files that have class-level @babok (e.g., BidValidator, ReservePriceValidator), individual METHODS do NOT have @babok tags. |
| **Tests** | Most `src/Yith\Auctions\**` services HAVE unit tests (AutoBidServiceTest, SealedBidServiceTest, AuctionStateManagerTest, EntryFeePaymentServiceTest, CommissionCalculatorTest, RefundSchedulerServiceTest, BidPaymentIntegrationTest, AuctionOutcomePaymentIntegrationTest, BidQueueTest, Repository tests, Integration hook tests). Legacy `includes/` code has NO automated tests (0% coverage per RTM). |
| **RTM completeness** | RTM.md references requirements BR-001..BR-008, FR-001..FR-409. REQUIREMENTS_COMPLETE.md references REQ-AUTO-001..009, REQ-SEALED-001..008, REQ-ENTRY-001..008, REQ-COMM-001..007, REQ-POST-001..007, REQ-NOTIF-001..008, REQ-CART-001..005. Gap: RTM does not map to REQUIREMENTS_COMPLETE.md IDs. Gap: "Events" (user's discussion topic) not in RTM at all. Gap: "clearance vs regular products" not fully traced. |

---

## 2. FILES/CLASSES/FUNCTIONS MISSING @babok TAGS

### 2.1 src/Yith\Auctions\Services\ — Missing @babok on ALL files

| File | Class | Methods | Missing @babok |
|------|-------|---------|----------------|
| `src/Services/AutoBidding/AutoBidService.php` | `AutoBidService` | `__construct`, `setAutoBid`, `cancelAutoBid`, `updateMaximum`, `processOutbid`, `getAutoBid`, `getUserAutoBids`, `getHistory` | Class + all 8 methods |
| `src/Services/AutoBidding/ProxyBiddingEngine.php` | `ProxyBiddingEngine` | `__construct`, `calculateProxyBid`, `doesProxyBidWin`, `determineWinningBid`, `shouldPlaceCounterBid`, `simulateBidding` | Class + all 6 methods |
| `src/Services/SealedBidding/SealedBidService.php` | `SealedBidService` | `__construct`, `submitSealedBid`, `getSealedBidStatus`, `revealAllBids`, `getSealedBidHistory`, `getAuctionBidStatistics`, `checkKeyRotation`, `cleanupExpiredKeys`, `getKeyStatistics` | Class + all 9 methods |
| `src/Services/SealedBidding/AuctionStateManager.php` | `AuctionStateManager` | `__construct`, `getCurrentState`, `transitionToActiveBid`, `transitionToActiveSealed`, `transitionToEndedReveal`, `transitionToCompleted`, `isValidTransition`, `getValidStates`, `getStateHistory`, `isTerminalState`, `allowsBidSubmission`, `requiresReveal`, `transitionState` (private) | Class + all 13 methods |
| `src/Services/EntryFees/EntryFeePaymentService.php` | `EntryFeePaymentService` | `__construct`, `storePaymentMethod`, `authorizeEntryFee`, `captureEntryFee`, `scheduleRefund`, `processScheduledRefund`, `getAuctionPayments`, `getRefundStatus`, `validateCardDetails` (private) | Class + all 9 methods |
| `src/Services/EntryFees/CommissionCalculator.php` | `CommissionCalculator` | `__construct`, `calculateEntryFee`, `calculateFinalValueFee`, `calculateProcessorFee`, `generateCommissionBreakdown`, `applyCommissionAtCompletion`, `getFVFRateForPrice` (private), `getEntryFeeTiers`, `getFVFTiers`, `getProcessorFees`, `setPassthroughProcessorFees`, `getPassthroughProcessorFees` | Class + all 11 methods |
| `src/Services/EntryFees/RefundSchedulerService.php` | `RefundSchedulerService` | `__construct`, `processScheduledRefunds`, `processRefund` (private), `notifyBidder` (private), `getProcessingStats`, `retryFailedRefund`, `pruneRefundRecords` | Class + all 6 methods |
| `src/Services/AuctionOutcomePaymentIntegration.php` | `AuctionOutcomePaymentIntegration` | `__construct`, `processAuctionOutcome`, `getWinningBid` (private), `getOutbidBids` (private), `captureEntryFeeForWinner` (private), `scheduleRefundForOutbidBidder` (private), `createAuctionOrderForWinner` (private), `sendOutcomeNotifications` (private), `getErrorMessage` | Class + all 9 methods (uses `@covers-requirement` instead of `@babok`) |
| `src/Services/BidQueue.php` | `BidQueue` | `__construct`, `enqueue`, `dequeue`, `getSize`, `clear`, `flush`, `retry`, `setRetryPolicy`, `getRetryPolicy`, `markCompleted`, `markFailed`, `moveToDeadLetter`, `getDeadLetterJobs`, `setPriority`, `getJob` | Class + all 14 methods |
| `src/Services/BidPaymentIntegration.php` | `BidPaymentIntegration` | `__construct`, `authorizePaymentForBid`, `getErrorMessage`, `isEntryFeeEnabled` (private), `getBidderPaymentMethod` (private), `generateIdempotencyKey` (private) | Class + all 6 methods |

### 2.2 src/Yith\Auctions\Repository\ — Missing @babok on ALL files

| File | Class | Methods | Missing @babok |
|------|-------|---------|----------------|
| `src/Repository/AutoBidRepository.php` | `AutoBidRepository` | `__construct`, `getById`, `getActiveForAuctionUser`, `getActiveForAuction`, `getForUser`, `create`, `update`, `delete`, `recordHistory`, `getHistory` | Class + all 10 methods |
| `src/Repository/SealedBidRepository.php` | `SealedBidRepository` | `__construct`, `createSealedBid`, `getSealedBidById`, `getBidsForAuction`, `getUserSealedBid`, `getReadyForReveal`, `updateBidStatus`, `recordHistory`, `getHistory`, `getUnrevealedBids`, `deleteSealedBid`, `getAuctionStatistics` | Class + all 12 methods |
| `src/Repository/AuctionStateRepository.php` | `AuctionStateRepository` | `__construct`, `getCurrentState`, `updateState`, `getStateHistory`, `getAuctionsByState`, `getStateChangeCount`, `getTimeInCurrentState`, `getLatestTransitionMetadata`, `initializeState`, `generateUUID` (private) | Class + all 9 methods |
| `src/Repository/EntryFeeRepository.php` | `EntryFeeRepository` | `__construct`, `recordEntryFee`, `updateEntryFeeStatus`, `getEntryFee`, `getBidderEntryFee`, `recordCommission`, `updateCommissionStatus`, `getCommission`, `getAuctionCommissions`, `recordTransaction`, `getEntryFeeStatistics` | Class + all 11 methods |
| `src/Repository/PaymentAuthorizationRepository.php` | `PaymentAuthorizationRepository` | `__construct`, `storePaymentMethod`, `getPaymentMethodForUser`, `recordAuthorization`, `updateAuthorizationStatus`, `getAuthorizationById`, `getAuthorizationByBid`, `getAuthorizationsByAuction`, `scheduleRefund`, `getRefundByBid`, `getPendingRefunds`, `updateRefundStatus`, `getAuthorizationHistory`, `getFailedAuthorizations`, `getRefundById`, `getFailedRefunds`, `pruneOldRecords` | Class + all 17 methods |

### 2.3 src/Yith\Auctions\Database\ — Missing @babok on ALL files

| File | Class | Methods | Missing @babok |
|------|-------|---------|----------------|
| `src/Database/DatabaseSetup.php` | `DatabaseSetup` | `__construct`, `initialize`, `migrate`, `getTableName`, `getBaseTableName`, `getWpdb`, `getMigration`, `isReady`, `uninstall`, `getDiagnostics` | Class + all 10 methods |
| `src/Database/AutoBiddingMigration.php` | `AutoBiddingMigration` | `__construct`, `migrate`, `createAutoBidsTable` (private), `createAutoBidHistoryTable` (private), `rollback` | Class + all 5 methods |
| `src/Database/DatabaseSetup.php` (also) | `DatabaseSetup` | See above | — |
| `src/Database/EntryFeesMigration.php` | `EntryFeesMigration` | (not yet read) | Class + methods |
| `src/Database/SealedBiddingMigration.php` | `SealedBiddingMigration` | (not yet read) | Class + methods |
| `src/Database/Migration.php` | `Migration` | (not yet read) | Class + methods |
| `src/Database/Migrations/CreateBidQueueTable.php` | (not yet read) | — | Class + methods |
| `src/Database/Migrations/PaymentAuthorizationMigration.php` | (not yet read) | — | Class + methods |
| `src/Database/QueueServiceFactory.php` | `QueueServiceFactory` | (not yet read) | Class + methods |

### 2.4 src/Yith\Auctions\Integration\ — Missing @babok on ALL files

| File | Class | Methods | Missing @babok |
|------|-------|---------|----------------|
| `src/Integration/BidPlacementAjaxHook.php` | `BidPlacementAjaxHook` | `__construct`, `register`, `authorizePaymentForBid`, `generateBidId` (private) | Class + all 4 methods |
| `src/Integration/AuctionOutcomeHook.php` | `AuctionOutcomeHook` | `__construct`, `register`, `checkCompletedAuctions`, `processAuctionOutcome` (private), `getCompletedAuctionsNeedingProcessing` (private), `getAuditTrail`, `manuallyProcessOutcome` | Class + all 7 methods |
| `src/Integration/RefundSchedulerCronIntegration.php` | `RefundSchedulerCronIntegration` | `__construct`, `register`, `processScheduledRefunds`, `unschedule`, `getStatus`, `getStatistics`, `manuallyTriggerProcessing`, `isProcessingInProgress` (private), `setProcessingInProgress` (private), `getProcessingLogs`, `getQueueStatus`, `retryFailedRefund` | Class + all 11 methods |

### 2.5 src/Yith\Auctions\Traits\ — Missing @babok on ALL files

| File | Trait | Methods | Missing @babok |
|------|-------|---------|----------------|
| `src/Traits/LoggerTrait.php` | `LoggerTrait` | `setLogLevel`, `logError`, `logWarning`, `logInfo`, `logDebug`, `log` (private) | Trait + all 6 methods |
| `src/Traits/RepositoryTrait.php` | `RepositoryTrait` | `initRepository`, `getTable`, `query`, `queryRow`, `queryVar`, `beginTransaction`, `commit`, `rollback` | Trait + all 8 methods |
| `src/Traits/ValidationTrait.php` | `ValidationTrait` | `validateRequired`, `validateNumeric`, `validateInteger`, `validateRange`, `validateEnum`, `validateEmail`, `validateUUID`, `validateDecimalPlaces` | Trait + all 8 methods |

### 2.6 src/Yith\Auctions\ValueObjects\ — Missing @babok on ALL files

| File | Class | Methods | Missing @babok |
|------|-------|---------|----------------|
| `src/ValueObjects/Money.php` | `Money` | `__construct` (private), `fromFloat`, `fromString`, `fromCents`, `value`, `asFloat`, `cents`, `add`, `subtract`, `multiply`, `equals`, `greaterThan`, `lessThan`, `__toString` | Class + all 13 methods |
| `src/ValueObjects/AutoBidStatus.php` | `AutoBidStatus` | `isValid`, `isTerminal`, `isBiddingActive` | Class + all 3 methods |
| `src/ValueObjects/AuctionStatus.php` | `AuctionStatus` | `isValid`, `isTerminal`, `isBiddingAllowed` | Class + all 3 methods |

### 2.7 src/Yith\Auctions\Exceptions\ — Missing @babok on ALL files

| File | Class(es) | Methods | Missing @babok |
|------|-----------|---------|----------------|
| `src/Exceptions/AuctionException.php` | `AuctionException` | `__construct`, `getContext`, `setContext`, `toArray` | Class + all 4 methods |
| `src/Exceptions/ProxyBidValidationException.php` | `ProxyBidValidationException`, `InvalidBidException`, `AuctionStateException`, `InvalidStateException`, `DatabaseException`, `ResourceNotFoundException` | `getFailedRules`, `addFailedRule` (on ProxyBidValidationException); constructors on all | Class + methods on all 6 classes |
| `src/Exceptions/Queue/ConnectionException.php` | `ConnectionException`, `ValidationException`, `OverflowException`, `MaxRetriesExceededException`, `JobNotFoundException`, `TaskTimeoutException`, `WorkerException` | (all extend AuctionException, no custom methods) | Class on all 7 classes |

### 2.8 src/Yith\Auctions\Contracts\ — Missing @babok on interface methods

| File | Interface | Methods | Missing @babok |
|------|-----------|---------|----------------|
| `src/Contracts/PaymentGatewayInterface.php` | `PaymentGatewayInterface` | `createPaymentMethod`, `authorizePayment`, `capturePayment`, `refundPayment`, `verifyPaymentMethod`, `getPaymentMethodDetails`, `getProviderName` | Interface + all 7 methods |

### 2.9 src/ksfraser\ — Missing @babok on non-Auction files (Dashboard, WordPress, etc.)

| File | Class | Notes |
|------|-------|-------|
| `src/ksfraser/Cache/CacheManager.php` | `CacheManager` | No @babok |
| `src/ksfraser/Database/Schema/DatabaseSchemaInitializer.php` | `DatabaseSchemaInitializer` | No @babok |
| `src/ksfraser/Database/Performance/QueryPerformanceAnalyzer.php` | `QueryPerformanceAnalyzer` | No @babok |
| `src/ksfraser/Database/Migration/DatabaseMigrator.php` | `DatabaseMigrator` | No @babok |
| `src/ksfraser/Database/Migration/DatabaseMigration.php` | `DatabaseMigration` | No @babok |
| `src/ksfraser/Database/Migration/CreateDashboardViewsTable.php` | — | No @babok |
| `src/ksfraser/Database/Migration/CreateBatchJobsTable.php` | — | No @babok |
| `src/ksfraser/Monitoring/PerformanceMonitor.php` | `PerformanceMonitor` | No @babok |
| `src/ksfraser/Plugin/Hooks/PluginActivationHooks.php` | `PluginActivationHooks` | No @babok |
| `src/ksfraser/Services/Dashboard/ReportGeneratorService.php` | `ReportGeneratorService` | No @babok |
| `src/ksfraser/Services/Dashboard/PayoutDataService.php` | `PayoutDataService` | No @babok |
| `src/ksfraser/Services/Dashboard/DashboardDataService.php` | `DashboardDataService` | No @babok |
| `src/ksfraser/Services/Dashboard/BatchJobService.php` | `BatchJobService` | No @babok |
| `src/ksfraser/UI/Dashboard/SettlementDashboard.php` | `SettlementDashboard` | No @babok |
| `src/ksfraser/UI/Dashboard/SellerPayoutDashboard.php` | `SellerPayoutDashboard` | No @babok |
| `src/ksfraser/UI/Dashboard/FinancialReportsDashboard.php` | `FinancialReportsDashboard` | No @babok |
| `src/ksfraser/UI/Dashboard/BatchOperationsDashboard.php` | `BatchOperationsDashboard` | No @babok |
| `src/ksfraser/UI/Dashboard/AdminReportingDashboard.php` | `AdminReportingDashboard` | No @babok |
| `src/ksfraser/WordPress/Admin/DashboardPageController.php` | `DashboardPageController` | No @babok |
| `src/ksfraser/WordPress/Admin/DashboardMenuRegistration.php` | `DashboardMenuRegistration` | No @babok |
| `src/ksfraser/WordPress/Shortcodes/DashboardShortcodes.php` | `DashboardShortcodes` | No @babok |
| `src/ksfraser/WordPress/Capabilities/CapabilityRegistration.php` | `CapabilityRegistration` | No @babok |
| `src/ksfraser/WordPress/Assets/AssetEnqueuer.php` | `AssetEnqueuer` | No @babok |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/ConfirmationScreen.php` | `ConfirmationScreen` | Has @babok FR-301 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/ProductCloner.php` | `ProductCloner` | Has @babok FR-305 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/InventoryHoldManager.php` | `InventoryHoldManager` | Has @babok FR-304 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/StockAdapter.php` | `StockAdapter` | Has @babok FR-304 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/Calendar/CalendarInviteGenerator.php` | `CalendarInviteGenerator` | Has @babok FR-405/FR-404 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/Event/TicketCheckInService.php` | `TicketCheckInService` | Has @babok FR-404 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/Pdf/SimplePdfGenerator.php` | `SimplePdfGenerator` | Has @babok FR-403 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/Pdf/PdfGenerator.php` | `PdfGenerator` | Has @babok FR-403 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/Pdf/EticketPdf.php` | `EticketPdf` | Has @babok FR-403 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/Barcode/QrCodeGenerator.php` | `QrCodeGenerator` | Has @babok FR-402 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Service/Barcode/QrCode.php` | `QrCode` | Has @babok FR-402 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Integration/AuctionAdmin.php` | `AuctionAdmin` | Has @babok FR-406 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Integration/AuctionFrontend.php` | `AuctionFrontend` | Has @babok FR-406 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Integration/AuctionAjaxHandler.php` | `AuctionAjaxHandler` | Has @babok FR-406 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Integration/Plugin/JsBootstrap.php` | `JsBootstrap` | Has @babok FR-001 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Integration/ConfirmationScreenIntegration.php` | `ConfirmationScreenIntegration` | Has @babok FR-301 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Integration/AdminCloneScreen.php` | `AdminCloneScreen` | Has @babok FR-305 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Integration/Plugin.php` | `Plugin` | No @babok |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Integration/AuctionDependencies.php` | `AuctionDependencies` | Has @babok NFR-001/FR-301/FR-404 at class level only; methods missing |
| `src/ksfraser/Wordpress/Woocommerce/Auction/Repository/BidRepository.php` | `BidRepository` | Has @babok FR-004 at class level only; methods missing |

**Note**: All ksfraser Wordpress Auction domain files (BidValidator, ReservePriceValidator, EntryFeeCalculator, BidIncrementCalculator, StartingPriceProvider, AuctionOutcomeDeterminer, DutchAuctionOutcomeDeterminer, MultiItemAuction, MultiItemWinner, MultiItemOutcome, BidderBid, BuyNowLink, BuyNowLinkProvider, EventProduct, SeatingType, SeatingClass, Ticket, TicketStatus, TicketBarcode, DutchAuction, DutchBid, DutchAuctionEngine, DutchAuctionOutcome, TicketCheckInResult, InventoryHoldPolicy, DefaultInventoryHoldPolicy, InventoryHoldDecision, StockType, PercentageCommission, FlatFeeCommission, HybridCommission, CommissionModel, CommissionCalculator — domain) have class-level @babok tags but NO method-level @babok tags.

### 2.10 includes/ — Legacy YITH files (have @babok at class level, missing on methods)

| File | Class | Has @babok | Missing @babok on methods |
|------|-------|------------|---------------------------|
| `includes/class.yith-wcact-auction.php` | `YITH_WCACT_Auction` | Yes (FR-001) | All methods missing |
| `includes/class.yith-wcact-auction-product.php` | `YITH_WCACT_Auction_Product` | Yes (FR-001) | All methods missing |
| `includes/class.yith-wcact-auction-frontend.php` | `YITH_WCACT_Auction_Frontend` | Yes (FR-005) | All methods missing |
| `includes/class.yith-wcact-auction-finish-auction.php` | `YITH_WCACT_Auction_Finish_Auction` | Yes (FR-007) | All methods missing |
| `includes/class.yith-wcact-auction-db.php` | `YITH_WCACT_Auction_DB` | Yes (FR-004) | All methods missing |
| `includes/class.yith-wcact-auction-bids.php` | `YITH_WCACT_Auction_Bids` | Yes (FR-004) | All methods missing |
| `includes/class.yith-wcact-auction-ajax.php` | `YITH_WCACT_Auction_Ajax` | Yes (FR-002) | All methods missing |
| `includes/class.yith-wcact-auction-admin.php` | `YITH_WCACT_Auction_Admin` | Yes (FR-002) | All methods missing |
| `includes/class.yith-wcact-auction-my-auctions.php` | `YITH_WCACT_Auction_My_Auctions` | Yes (FR-006) | All methods missing |

### 2.11 includes/services/ — Legacy service files (no @babok at all)

| File | Class | Missing @babok |
|------|-------|----------------|
| `includes/services/AutoBiddingEngine.php` | `AutoBiddingEngine` | Class + all methods |
| `includes/services/BidIncrementCalculator.php` | `BidIncrementCalculator` | Class + all methods |
| `includes/services/CommissionCalculator.php` | `CommissionCalculator` | Class + all methods |
| `includes/services/EntryFees/` ... | (various) | Class + all methods |
| `includes/services/ProxyBidService.php` | `ProxyBidService` | Class + all methods |
| `includes/services/PayoutService.php` | `PayoutService` | Class + all methods |
| `includes/services/SettlementBatchService.php` | `SettlementBatchService` | Class + all methods |
| `includes/services/SchedulerService.php` | `SchedulerService` | Class + all methods |
| `includes/services/RetryQueueProcessor.php` | `RetryQueueProcessor` | Class + all methods |
| `includes/services/ReportGeneratorService.php` | `ReportGeneratorService` | Class + all methods |
| (all other includes/services/*.php) | | Class + all methods |

### 2.12 includes/repositories/ — Legacy repository files (no @babok at all)

| File | Class | Missing @babok |
|------|-------|----------------|
| `includes/repositories/AutoBidLogRepository.php` | `AutoBidLogRepository` | Class + all methods |
| `includes/repositories/ProxyBidRepository.php` | `ProxyBidRepository` | Class + all methods |
| `includes/repositories/PayoutRepository.php` | `PayoutRepository` | Class + all methods |
| `includes/repositories/SettlementBatchRepository.php` | `SettlementBatchRepository` | Class + all methods |
| `includes/repositories/SchedulerConfigRepository.php` | `SchedulerConfigRepository` | Class + all methods |
| `includes/repositories/RetryScheduleRepository.php` | `RetryScheduleRepository` | Class + all methods |
| `includes/repositories/BatchLockRepository.php` | `BatchLockRepository` | Class + all methods |
| `includes/repositories/CommissionRuleRepository.php` | `CommissionRuleRepository` | Class + all methods |

### 2.13 includes/models/ — Legacy model files (no @babok at all)

| File | Class | Missing @babok |
|------|-------|----------------|
| `includes/models/AutoBidLog.php` | `AutoBidLog` | Class + all methods |
| `includes/models/ProxyBid.php` | `ProxyBid` | Class + all methods |
| `includes/models/SettlementBatch.php` | `SettlementBatch` | Class + all methods |
| `includes/models/SellerPayout.php` | `SellerPayout` | Class + all methods |
| `includes/models/SellerPayoutMethod.php` | `SellerPayoutMethod` | Class + all methods |
| `includes/models/CommissionRule.php` | `CommissionRule` | Class + all methods |
| `includes/models/CommissionResult.php` | `CommissionResult` | Class + all methods |
| `includes/models/TransactionResult.php` | `TransactionResult` | Class + all methods |
| `includes/models/BatchLock.php` | `BatchLock` | Class + all methods |
| `includes/models/RetrySchedule.php` | `RetrySchedule` | Class + all methods |
| `includes/models/SchedulerConfig.php` | `SchedulerConfig` | Class + all methods |
| `includes/models/DashboardData.php` | `DashboardData` | Class + all methods |
| `includes/models/BatchProcessingResult.php` | `BatchProcessingResult` | Class + all methods |

---

## 3. FUNCTIONS WITHOUT UNIT OR INTEGRATION TESTS

### 3.1 src/Yith\Auctions\Services\ — Functions WITHOUT tests

| File | Class | Method | Has Test? | Notes |
|------|-------|--------|-----------|-------|
| `src/Services/AutoBidding/AutoBidService.php` | `AutoBidService` | `__construct` | NO | Constructor DI not tested directly |
| | | `setAutoBid` | YES | AutoBidServiceTest |
| | | `cancelAutoBid` | YES | AutoBidServiceTest |
| | | `updateMaximum` | YES | AutoBidServiceTest |
| | | `processOutbid` | YES | AutoBidServiceTest |
| | | `getAutoBid` | YES | AutoBidServiceTest |
| | | `getUserAutoBids` | YES | AutoBidServiceTest |
| | | `getHistory` | YES | AutoBidServiceTest |
| `src/Services/AutoBidding/ProxyBiddingEngine.php` | `ProxyBiddingEngine` | `__construct` | NO | ProxyBiddingEngineTest tests methods but not constructor injection |
| | | `calculateProxyBid` | YES | ProxyBiddingEngineTest |
| | | `doesProxyBidWin` | YES | ProxyBiddingEngineTest |
| | | `determineWinningBid` | YES | ProxyBiddingEngineTest |
| | | `shouldPlaceCounterBid` | YES | ProxyBiddingEngineTest |
| | | `simulateBidding` | YES | ProxyBiddingEngineTest |
| `src/Services/SealedBidding/SealedBidService.php` | `SealedBidService` | All methods | YES | SealedBidServiceTest exists |
| `src/Services/SealedBidding/AuctionStateManager.php` | `AuctionStateManager` | All methods | YES | AuctionStateManagerTest exists |
| `src/Services/EntryFees/EntryFeePaymentService.php` | `EntryFeePaymentService` | All methods | YES | EntryFeePaymentServiceTest exists |
| `src/Services/EntryFees/CommissionCalculator.php` | `CommissionCalculator` | All methods | YES | CommissionCalculatorTest exists |
| `src/Services/EntryFees/RefundSchedulerService.php` | `RefundSchedulerService` | All methods | YES | RefundSchedulerServiceTest exists |
| `src/Services/AuctionOutcomePaymentIntegration.php` | `AuctionOutcomePaymentIntegration` | All methods | YES | AuctionOutcomePaymentIntegrationTest exists |
| `src/Services/BidQueue.php` | `BidQueue` | All methods | YES | BidQueueTest exists |
| `src/Services/BidPaymentIntegration.php` | `BidPaymentIntegration` | All methods | YES | BidPaymentIntegrationTest exists |

### 3.2 src/Yith\Auctions\Repository\ — Functions WITHOUT tests

| File | Class | Method | Has Test? |
|------|-------|--------|-----------|
| `src/Repository/AutoBidRepository.php` | `AutoBidRepository` | All methods | PARTIAL — RepositoryTest.php may cover some; no dedicated AutoBidRepositoryTest |
| `src/Repository/SealedBidRepository.php` | `SealedBidRepository` | All methods | NO — no SealedBidRepositoryTest |
| `src/Repository/AuctionStateRepository.php` | `AuctionStateRepository` | All methods | YES — AuctionStateRepositoryTest exists |
| `src/Repository/EntryFeeRepository.php` | `EntryFeeRepository` | All methods | NO — no EntryFeeRepositoryTest |
| `src/Repository/PaymentAuthorizationRepository.php` | `PaymentAuthorizationRepository` | All methods | YES — PaymentAuthorizationRepositoryTest exists |

### 3.3 src/Yith\Auctions\Integration\ — Functions WITHOUT tests

| File | Class | Method | Has Test? |
|------|-------|--------|-----------|
| `src/Integration/BidPlacementAjaxHook.php` | `BidPlacementAjaxHook` | All methods | YES — BidPlacementAjaxHookTest exists |
| `src/Integration/AuctionOutcomeHook.php` | `AuctionOutcomeHook` | All methods | YES — AuctionOutcomeHookTest exists |
| `src/Integration/RefundSchedulerCronIntegration.php` | `RefundSchedulerCronIntegration` | All methods | YES — RefundSchedulerCronIntegrationTest exists |

### 3.4 src/Yith\Auctions\Database\ — Functions WITHOUT tests

| File | Class | Method | Has Test? |
|------|-------|--------|-----------|
| `src/Database/DatabaseSetup.php` | `DatabaseSetup` | All methods | NO — no DatabaseSetupTest |
| `src/Database/AutoBiddingMigration.php` | `AutoBiddingMigration` | All methods | NO — no AutoBiddingMigrationTest |
| `src/Database/EntryFeesMigration.php` | `EntryFeesMigration` | All methods | NO — no EntryFeesMigrationTest |
| `src/Database/SealedBiddingMigration.php` | `SealedBiddingMigration` | All methods | NO — no SealedBiddingMigrationTest |
| `src/Database/Migration.php` | `Migration` | All methods | PARTIAL — DatabaseMigratorTest exists but not Migration base |
| `src/Database/Migrations/CreateBidQueueTable.php` | — | — | NO — no migration test |
| `src/Database/Migrations/PaymentAuthorizationMigration.php` | — | — | YES — PaymentAuthorizationMigrationTest exists |
| `src/Database/QueueServiceFactory.php` | `QueueServiceFactory` | All methods | NO — no test |

### 3.5 src/Yith\Auctions\Traits\ — Functions WITHOUT tests

| File | Trait | Method | Has Test? |
|------|-------|--------|-----------|
| `src/Traits/LoggerTrait.php` | `LoggerTrait` | All methods | NO — no LoggerTraitTest |
| `src/Traits/RepositoryTrait.php` | `RepositoryTrait` | All methods | NO — no RepositoryTraitTest |
| `src/Traits/ValidationTrait.php` | `ValidationTrait` | All methods | NO — no ValidationTraitTest |

### 3.6 src/Yith\Auctions\ValueObjects\ — Functions WITHOUT tests

| File | Class | Method | Has Test? |
|------|-------|--------|-----------|
| `src/ValueObjects/Money.php` | `Money` | All methods | NO — no MoneyTest |
| `src/ValueObjects/AutoBidStatus.php` | `AutoBidStatus` | All methods | NO — no AutoBidStatusTest |
| `src/ValueObjects/AuctionStatus.php` | `AuctionStatus` | All methods | NO — no AuctionStatusTest |

### 3.7 src/Yith\Auctions\Exceptions\ — Functions WITHOUT tests

| File | Class | Method | Has Test? |
|------|-------|--------|-----------|
| `src/Exceptions/AuctionException.php` | `AuctionException` | All methods | NO — no AuctionExceptionTest |
| `src/Exceptions/ProxyBidValidationException.php` | All 6 exception classes | All methods | NO — no exception tests |
| `src/Exceptions/Queue/ConnectionException.php` | All 7 exception classes | All methods | NO — no exception tests |

### 3.8 src/Yith\Auctions\Contracts\ — Functions WITHOUT tests

| File | Interface | Method | Has Test? |
|------|-----------|--------|-----------|
| `src/Contracts/PaymentGatewayInterface.php` | `PaymentGatewayInterface` | All 7 methods | NO — no interface contract test |

### 3.9 includes/ — Legacy YITH code (NO TESTS AT ALL — 0% coverage per RTM.md)

All files in `includes/` have ZERO automated test coverage:

| File | Class | Has Test? |
|------|-------|-----------|
| `includes/class.yith-wcact-auction.php` | `YITH_WCACT_Auction` | NO |
| `includes/class.yith-wcact-auction-product.php` | `YITH_WCACT_Auction_Product` | NO |
| `includes/class.yith-wcact-auction-frontend.php` | `YITH_WCACT_Auction_Frontend` | NO |
| `includes/class.yith-wcact-auction-finish-auction.php` | `YITH_WCACT_Auction_Finish_Auction` | NO |
| `includes/class.yith-wcact-auction-db.php` | `YITH_WCACT_Auction_DB` | NO |
| `includes/class.yith-wcact-auction-bids.php` | `YITH_WCACT_Auction_Bids` | NO |
| `includes/class.yith-wcact-auction-ajax.php` | `YITH_WCACT_Auction_Ajax` | NO |
| `includes/class.yith-wcact-auction-admin.php` | `YITH_WCACT_Auction_Admin` | NO |
| `includes/class.yith-wcact-auction-my-auctions.php` | `YITH_WCACT_Auction_My_Auctions` | NO |
| `includes/validators/PayoutMethodValidator.php` | `PayoutMethodValidator` | YES — PayoutMethodValidatorTest exists |
| `includes/services/*.php` | All legacy services | NO dedicated tests |
| `includes/repositories/*.php` | All legacy repositories | NO dedicated tests |
| `includes/models/*.php` | All legacy models | NO dedicated tests |
| `includes/migrations/*.php` | All legacy migrations | PARTIAL — some migration tests exist |
| `includes/WpCron/*.php` | WpCronSchedulerBootstrap, WpCronEventHandler, SchedulerRunner | YES — tests exist |
| `includes/class.yith-wcact-bid-increment.php` | — | NO |

### 3.10 src/ksfraser\ — Functions WITHOUT tests

| File | Class | Has Test? |
|------|-------|-----------|
| All `src/ksfraser/Cache/*`, `src/ksfraser/Database/*`, `src/ksfraser/Monitoring/*`, `src/ksfraser/Plugin/*`, `src/ksfraser/Services/Dashboard/*`, `src/ksfraser/UI/Dashboard/*`, `src/ksfraser/WordPress/*` | Various | PARTIAL — some have tests (e.g., DashboardShortcodesTest, CapabilityRegistrationTest, AssetEnqueuerTest, DashboardMenuRegistrationTest, PerformanceMonitorTest, CacheManagerTest, DatabaseMigratorTest, etc.) |
| `src/ksfraser/Wordpress/Woocommerce/Auction/*` domain + service files | Various | YES — tests exist for the tested ones listed in RTM |

---

## 4. LOGIC CONSTRUCTS (if/else/switch) REQUIRING MORE THAN 1 TEST

Per AGENTS.md: "THERE SHOULD BE FEW IF/THEN/ELSE BLOCKS NOR SWITCH STATEMENTS." Each distinct branch needs a separate test.

### 4.1 ProxyBiddingEngine::calculateProxyBid() — 4+ tests needed

File: `src/Services/AutoBidding/ProxyBiddingEngine.php:64-123`

| Condition | Test needed |
|-----------|-------------|
| `$incoming_float >= $maximum_float` → returns null (auto-bidder lost) | Test: incoming bid equals max |
| `$incoming_float >= $maximum_float` → returns null (auto-bidder lost) | Test: incoming bid exceeds max |
| `$proxy_bid_float <= $incoming_float` (increment too small) → fallback path | Test: increment calculator returns 0 or negative |
| Normal path: `$proxy_bid_float = min($proxy_bid_float, $maximum_float)` | Test: proxy bid capped at maximum |
| Normal path: `$proxy_bid_float > $incoming_float` | Test: normal proxy bid calculation |

### 4.2 ProxyBiddingEngine::shouldPlaceCounterBid() — 5+ tests needed

File: `src/Services/AutoBidding/ProxyBiddingEngine.php:182-209`

| Condition | Test needed |
|-----------|-------------|
| `$auto_bid['status'] !== 'ACTIVE'` → returns false | Test: non-active status |
| `!in_array($auction_status, ['ACTIVE', 'ENDING_SOON', 'EXTENDED'])` → returns false | Test: 3 invalid statuses + 3 valid statuses |
| `(int)$new_bid['user_id'] === (int)$auto_bid['user_id']` → returns false | Test: same user bidding against self |
| `$new_bid_amount < $auto_bid_max` → returns true | Test: incoming bid below max |
| `$new_bid_amount >= $auto_bid_max` → returns false | Test: incoming bid at/above max |

### 4.3 ProxyBiddingEngine::determineWinningBid() — 2+ tests needed

File: `src/Services/AutoBidding/ProxyBiddingEngine.php:151-165`

| Condition | Test needed |
|-----------|-------------|
| `$this->doesProxyBidWin($proxy_bid, $competing_bid)` → true | Test: proxy bid wins |
| `$this->doesProxyBidWin($proxy_bid, $competing_bid)` → false | Test: competing bid wins |

### 4.4 AutoBidService::setAutoBid() — 4+ tests needed

File: `src/Services/AutoBidding/AutoBidService.php:94-139`

| Condition | Test needed |
|-----------|-------------|
| Validation: `$existing` auto-bid exists → throws InvalidArgumentException | Test: duplicate auto-bid for same user/auction |
| Validation: `$maximum_bid` out of range → throws InvalidArgumentException | Test: bid below 0.01 or above 999999.99 |
| Success path → creates auto-bid + history + log | Test: valid creation |
| Repository `create()` fails → throws RuntimeException | Test: DB failure |

### 4.5 AutoBidService::cancelAutoBid() — 3+ tests needed

File: `src/Services/AutoBidding/AutoBidService.php:149-176`

| Condition | Test needed |
|-----------|-------------|
| `$auto_bid` not found → throws InvalidArgumentException | Test: non-existent auto-bid ID |
| `AutoBidStatus::isTerminal($auto_bid['status'])` → throws InvalidArgumentException | Test: already cancelled/completed auto-bid |
| Success path → updates status + history + log | Test: valid cancellation |

### 4.6 AutoBidService::updateMaximum() — 3+ tests needed

File: `src/Services/AutoBidding/AutoBidService.php:189-225`

| Condition | Test needed |
|-----------|-------------|
| `$auto_bid` not found → throws InvalidArgumentException | Test: non-existent ID |
| `$new_maximum <= current maximum` → throws InvalidArgumentException | Test: decrease or equal bid |
| Success path → updates + history + log | Test: valid increase |

### 4.7 AutoBidService::processOutbid() — 6+ tests needed

File: `src/Services/AutoBidding/AutoBidService.php:242-345`

| Condition | Test needed |
|-----------|-------------|
| `$auto_bids` empty → returns false | Test: no active auto-bids on auction |
| `shouldPlaceCounterBid` returns false → continues (skip) | Test: auto-bid not eligible |
| Proxy bid null (lost) → updates status to LOST + history | Test: outbid at/above maximum |
| Proxy bid successful → queues job + updates + history + returns true | Test: normal counter-bid |
| `$this->bid_queue->enqueue()` throws → catch + log + continue | Test: queue failure (exception path) |
| Multiple auto-bids, some place counter-bids, some don't | Test: mixed auto-bid scenario |

### 4.8 SealedBidService::submitSealedBid() — 5+ tests needed

File: `src/Services/SealedBidding/SealedBidService.php:132-206`

| Condition | Test needed |
|-----------|-------------|
| `$existing` bid with status 'SUBMITTED' → throws LogicException | Test: duplicate sealed bid |
| Bid amount <= 0 → throws InvalidArgumentException | Test: zero or negative bid |
| Encryption fails (`$this->encryption->encrypt()` returns false) → throws RuntimeException | Test: encryption failure |
| Repository `createSealedBid()` returns false → throws RuntimeException | Test: DB storage failure |
| Success path → returns sealed_bid_id + log | Test: valid submission |

### 4.9 SealedBidService::revealAllBids() — 6+ tests needed

File: `src/Services/SealedBidding/SealedBidService.php:244-385`

| Condition | Test needed |
|-----------|-------------|
| Decryption fails (`$plaintext_bid === false`) → marks REJECTED + continues | Test: tampered/wrong key bid |
| Hash mismatch → marks REJECTED + continues | Test: hash verification failure |
| Success path → marks REVEALED + returns bid | Test: valid bid reveal |
| Individual bid processing throws exception → catch + failed_bids + continue | Test: unexpected error on one bid |
| Transaction commits → returns success + statistics | Test: all bids reveal successfully |
| Top-level exception → ROLLBACK + throws | Test: critical failure mid-transaction |

### 4.10 AuctionStateManager::transitionState() (private) — 6+ tests needed

File: `src/Services/SealedBidding/AuctionStateManager.php:456-536`

| Condition | Test needed |
|-----------|-------------|
| `$auction_id <= 0` → throws AuctionStateException | Test: invalid auction ID |
| `!in_array($to_state, self::VALID_STATES)` → throws AuctionStateException | Test: invalid target state |
| `!$this->isValidTransition($from_state, $to_state)` → throws InvalidStateException | Test: invalid transition (e.g., COMPLETED → UPCOMING) |
| `$from_state === $to_state` → returns true (idempotent) | Test: same state transition |
| DB update fails → ROLLBACK + throws AuctionStateException | Test: DB failure |
| Success → COMMIT + log + returns true | Test: valid transition |

### 4.11 EntryFeePaymentService::authorizeEntryFee() — 4+ tests needed

File: `src/Services/EntryFees/EntryFeePaymentService.php:231-318`

| Condition | Test needed |
|-----------|-------------|
| `$auction_id <= 0 || $user_id <= 0 || empty($bid_id)` → throws ValidationException | Test: invalid inputs |
| Payment gateway `authorizePayment()` throws → catches + records FAILED + re-throws | Test: payment failure |
| Success path → stores authorization + returns result | Test: valid authorization |

### 4.12 EntryFeePaymentService::captureEntryFee() — 3+ tests needed

File: `src/Services/EntryFees/EntryFeePaymentService.php:342-374`

| Condition | Test needed |
|-----------|-------------|
| `empty($auth_id) || $amount->getAmount() <= 0` → throws ValidationException | Test: invalid inputs |
| `$this->payment_gateway->capturePayment()` throws → updates CAPTURE_FAILED + re-throws | Test: capture failure |
| Success path → updates CAPTURED + returns result | Test: valid capture |

### 4.13 EntryFeePaymentService::scheduleRefund() — 3+ tests needed

File: `src/Services/EntryFees/EntryFeePaymentService.php:397-443`

| Condition | Test needed |
|-----------|-------------|
| `empty($auth_id) || $user_id <= 0` → throws ValidationException | Test: invalid inputs |
| Repository `scheduleRefund()` throws → catches + throws PaymentException | Test: scheduling failure |
| Success path → updates REFUND_PENDING + returns result | Test: valid schedule |

### 4.14 EntryFeePaymentService::processScheduledRefund() — 3+ tests needed

File: `src/Services/EntryFees/EntryFeePaymentService.php:467-516`

| Condition | Test needed |
|-----------|-------------|
| `empty($refund_id) || empty($auth_id)` → throws ValidationException | Test: invalid inputs |
| `$this->payment_gateway->refundPayment()` throws → updates REFUND_FAILED + re-throws | Test: refund failure |
| Success path → updates REFUNDED + returns result | Test: valid refund |

### 4.15 RefundSchedulerService::processScheduledRefunds() — 4+ tests needed

File: `src/Services/EntryFees/RefundSchedulerService.php:148-213`

| Condition | Test needed |
|-----------|-------------|
| `$pending_refunds` empty → returns early with zero stats | Test: no pending refunds |
| Individual `$this->processRefund($refund)` throws → catch + failed++ + continue | Test: one refund fails, others continue |
| All refunds succeed → stats all successful | Test: all succeed |
| Critical exception → throws PaymentException | Test: repository failure |

### 4.16 RefundSchedulerService::processRefund() (private) — 5+ tests needed

File: `src/Services/EntryFees/RefundSchedulerService.php:236-328`

| Condition | Test needed |
|-----------|-------------|
| `$this->repository->getAuthorizationById($auth_id)` returns null → throws Exception | Test: missing authorization |
| `$this->payment_gateway->refundPayment()` throws → catch + update FAILED + return false | Test: gateway failure |
| Success path → update PROCESSED + REFUNDED + notify + return true | Test: valid refund |
| `$this->notification_callback` not callable → skips notification | Test: no callback |
| `$this->notification_callback` throws → catch + warning + continue (return true) | Test: callback failure doesn't fail refund |

### 4.17 AuctionOutcomePaymentIntegration::processAuctionOutcome() — 6+ tests needed

File: `src/Services/AuctionOutcomePaymentIntegration.php:155-249`

| Condition | Test needed |
|-----------|-------------|
| `getWinningBid()` returns null → throws Exception | Test: no winning bid |
| `getAuthorization()` returns null → throws Exception | Test: no payment authorization |
| `captureEntryFeeForWinner()` returns FAILED → throws Exception | Test: capture failure |
| `createAuctionOrderForWinner()` returns null → throws Exception | Test: order creation failure |
| All succeed → returns SUCCESS + order_id + refund_count | Test: happy path |
| Some refunds fail → returns PARTIAL | Test: partial refund failures |

### 4.18 BidPaymentIntegration::authorizePaymentForBid() — 5+ tests needed

File: `src/Services/BidPaymentIntegration.php:127-233`

| Condition | Test needed |
|-----------|-------------|
| `isEntryFeeEnabled()` returns false → returns SKIPPED (no payment) | Test: entry fees disabled |
| `getBidderPaymentMethod()` returns empty → throws PaymentException NO_PAYMENT_METHOD | Test: no payment method stored |
| `$entry_fee_cents <= 0` → throws InvalidArgumentException | Test: invalid fee calculation |
| `$this->payment_gateway->authorizePayment()` throws → catches + re-throws PaymentException | Test: gateway failure |
| Unexpected exception → converts to PaymentException PAYMENT_PROCESSING_ERROR | Test: unexpected error |
| Success path → stores authorization + returns data | Test: valid authorization |

### 4.19 BidPlacementAjaxHook::authorizePaymentForBid() — 3+ tests needed

File: `src/Integration/BidPlacementAjaxHook.php:142-180`

| Condition | Test needed |
|-----------|-------------|
| `$this->payment_integration->authorizePaymentForBid()` throws PaymentException → re-throws | Test: payment failure propagates |
| Success path → adds authorization_id + bid_id + returns data | Test: valid authorization |

### 4.20 AuctionOutcomeHook::checkCompletedAuctions() — 3+ tests needed

File: `src/Integration/AuctionOutcomeHook.php:140-183`

| Condition | Test needed |
|-----------|-------------|
| `$completed_auctions` empty → returns early | Test: no completed auctions |
| `$this->processAuctionOutcome($auction_id)` throws → catch + error_count++ + continue | Test: one auction fails, others continue |
| All succeed → success_count++ | Test: all succeed |

### 4.21 AuctionOutcomeHook::processAuctionOutcome() (private) — 3+ tests needed

File: `src/Integration/AuctionOutcomeHook.php:208-247`

| Condition | Test needed |
|-----------|-------------|
| `$result['status'] === 'SUCCESS'` → marks paid + triggers action | Test: success path |
| `$result['status'] !== 'SUCCESS'` → triggers failed action + throws Exception | Test: failure path |

### 4.22 RefundSchedulerCronIntegration::processScheduledRefunds() — 4+ tests needed

File: `src/Integration/RefundSchedulerCronIntegration.php:234-310`

| Condition | Test needed |
|-----------|-------------|
| `$this->isProcessingInProgress()` → returns early (warning) | Test: concurrent execution blocked |
| `$this->refund_scheduler->processScheduledRefunds()` throws → catch + error action + finally unlock | Test: processing failure |
| Success path → triggers complete action + failed check | Test: normal processing |
| `$result['failed_count'] > 0` → triggers failed action | Test: some refunds failed |

### 4.23 AutoBidRepository::getForUser() — 2+ tests needed

File: `src/Repository/AutoBidRepository.php:99-113`

| Condition | Test needed |
|-----------|-------------|
| `$statuses` empty → query without IN clause | Test: no status filter |
| `$statuses` non-empty → query with IN clause | Test: with status filter |

### 4.24 SealedBidRepository::updateBidStatus() — 2+ tests needed

File: `src/Repository/SealedBidRepository.php:277-312`

| Condition | Test needed |
|-----------|-------------|
| `$new_status === 'REVEALED'` → sets revealed_at + plaintext_hash | Test: REVEALED status |
| `$new_status !== 'REVEALED'` → does not set revealed_at/plaintext_hash | Test: non-REVEALED status |

### 4.25 CommissionCalculator::calculateEntryFee() — 4+ tests needed

File: `src/Services/EntryFees/CommissionCalculator.php:143-169`

| Condition | Test needed |
|-----------|-------------|
| Value matches first tier (<= 100) → returns $10.00 | Test: low value |
| Value matches middle tier (<= 500) → returns $25.00 | Test: mid value |
| Value matches highest tier (<= PHP_INT_MAX) → returns $50.00 | Test: high value |
| `$entry_fee === null` fallback → returns last tier | Test: edge case fallback |

### 4.26 CommissionCalculator::calculateFinalValueFee() — 4+ tests needed

File: `src/Services/EntryFees/CommissionCalculator.php:182-215`

| Condition | Test needed |
|-----------|-------------|
| Price <= 500 → 12% rate | Test: low tier |
| Price <= 1000 → 10% rate | Test: mid tier |
| Price <= 5000 → 8% rate | Test: high tier |
| Price > 5000 → 5% rate | Test: max tier |

### 4.27 CommissionCalculator::calculateProcessorFee() — 3+ tests needed

File: `src/Services/EntryFees/CommissionCalculator.php:229-261`

| Condition | Test needed |
|-----------|-------------|
| Unknown `$payment_method` → throws InvalidArgumentException | Test: invalid method |
| Known method → calculates percentage + fixed | Test: each of stripe/paypal/credit_card |

### 4.28 BidValidator::isValid() — 3+ tests needed

File: `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/BidValidator.php:25-36`

| Condition | Test needed |
|-----------|-------------|
| `$bid <= $currentBid` → returns false | Test: bid not higher |
| `$this->rule !== null && !$this->rule->isValidNextBid()` → returns false | Test: rule rejects |
| Both pass → returns true | Test: valid bid |

### 4.29 AuctionOutcomeDeterminer::determine() — 4+ tests needed

File: `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/AuctionOutcomeDeterminer.php:23-51`

| Condition | Test needed |
|-----------|-------------|
| `!$auctionEnded` → returns not-ended outcome | Test: auction not ended |
| `$bids === []` → returns no-bids outcome | Test: no bids |
| Bids exist, reserve met → returns winner | Test: reserve met |
| Bids exist, reserve not met → returns no winner | Test: reserve not met |

### 4.30 DutchAuctionOutcomeDeterminer::determine() — 4+ tests needed

File: `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/DutchAuctionOutcomeDeterminer.php:23-51`

| Condition | Test needed |
|-----------|-------------|
| `!$auctionEnded` → returns not-ended outcome | Test: auction not ended |
| `$bids === []` → returns no-bids outcome | Test: no bids |
| Bids exist, lowest bid >= reserve → returns winner (lowest) | Test: reserve met |
| Bids exist, lowest bid < reserve → returns no winner | Test: reserve not met |

### 4.31 BidIncrementCalculator::next_bid() — 3+ tests needed

File: `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/BidIncrementCalculator.php:35-44`

| Condition | Test needed |
|-----------|-------------|
| `$currentBid >= $min && $currentBid < $max` → returns current + increment | Test: within range |
| No range matches → returns currentBid unchanged | Test: above all ranges |

### 4.32 BuyNowLinkProvider::provide() — 2+ tests needed

File: `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/BuyNowLinkProvider.php:30-43`

| Condition | Test needed |
|-----------|-------------|
| `$parentId === null` → returns null | Test: no parent product |
| `$parentId` valid → returns BuyNowLink | Test: valid parent |

### 4.33 MultiItemAuction logic — multiple branches

File: `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/MultiItemAuction.php`

Multiple if/else branches for qty selection, tie-breaking, per-item audit. Each branch needs a test.

### 4.34 InventoryHoldPolicy / DefaultInventoryHoldPolicy — regular vs clearance

File: `src/ksfraser/Wordpress/Woocommerce/Auction/Domain/InventoryHoldPolicy.php` and `DefaultInventoryHoldPolicy.php`

| Condition | Test needed |
|-----------|-------------|
| StockType::REGULAR → hold inventory | Test: regular item hold |
| StockType::CLEARANCE → no hold | Test: clearance item no hold |

---

## 5. RTM COMPLETENESS GAPS

| Gap | Detail |
|-----|--------|
| **RTM vs REQUIREMENTS_COMPLETE.md ID mismatch** | RTM uses BR-001..BR-008, FR-001..FR-409. REQUIREMENTS_COMPLETE.md uses REQ-AUTO-001..009, REQ-SEALED-001..008, REQ-ENTRY-001..008, REQ-COMM-001..007, REQ-POST-001..007, REQ-NOTIF-001..008, REQ-CART-001..005. No cross-mapping exists. |
| **"Events" feature missing from RTM** | User mentioned Events (open/general/assigned seating, seating classes, tickets, QR codes, check-in, calendar invites). FR-400..FR-406 cover some Event domain but RTM doesn't clearly map to REQUIREMENTS_COMPLETE.md. |
| **"Clearance vs regular products" not traced** | User mentioned tying up clearance products but not regular (or vice versa). FR-304 covers inventory hold (regular stock held before activation; clearance items no hold) but RTM doesn't explicitly trace this business rule. |
| **FR-408, FR-409 marked "planned only" in RTM** | AuctionFrontend and AdminCloneScreen have code but no tests. RTM says "not yet tested". |
| **BR-001, BR-004, BR-005 marked "untested" in RTM** | Auction product type, winner payment, admin visibility — legacy includes/ code with 0% test coverage. |
| **Legacy includes/ code: 0% automated test coverage** | All `includes/class.yith-wcact-*.php` files have no tests despite having @babok tags. |
| **@babok vs @requirement inconsistency** | ksfraser files use `@babok FR-XXX`. src/Yith\Auctions files use `@requirement REQ-XXX`. No file uses both. RTM requires both `@requirement` + `@babok` per method/class. |

---

## 6. COORDINATION RECOMMENDATIONS

1. **Add @babok tags first** to `src/Yith\Auctions\**` files (classes + methods) — Big Pickle can own this.
2. **Add missing tests** for untested repository classes (SealedBidRepository, EntryFeeRepository), DatabaseSetup, migrations, traits, value objects, exceptions, PaymentGatewayInterface.
3. **Add tests for legacy includes/ code** — 0% coverage, highest risk.
4. **Reconcile RTM.md with REQUIREMENTS_COMPLETE.md** — create cross-mapping table.
5. **Add method-level @babok tags** to ksfraser domain files that only have class-level tags.
6. **Map "Events" and "clearance vs regular" business rules** explicitly into RTM.
