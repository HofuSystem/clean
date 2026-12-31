# Order entry points and note handling

## Nano customer orders (2026-12-30, working tree based on ac9e9319)

- Nano appears in the shared order index at dashboard.orders.index with type=nano, using the standard OrdersResource, DataTable, filters, counters, and spreadsheet tools. The type tabs switch the Ajax URL and update the address bar without navigating away from the list. The dashboard type filter lives in OrdersService. Production reported a missing dashboardOrderType method on 2026-12-31; the service-local filter removes that dependency. The Nano import template creates requests through NanoWorkflow and requires customer consent. The Nano sidebar opens the Figma overview at dashboard.orders.index with type=nano and nano_overview=1. The overview uses its own presentation, with status metrics, a paginated Nano table and a selected-order panel. The shared Orders tab remains on DataTables. Nano home slides use active Nano sliders, filtered by address city or global coverage. The slider type migration carries over a configured banner.

- Source inspected in the orders package. `routes/api.php` registers authenticated client `nano/home`, `nano/slots`, `nano/orders`, preview, approval and private photo reads. List via `orders?type=nano` and read via `orders/{id}` with NanoResource. The legacy create and fast payment paths are separate.
- Run the Nano migration and Database\\Seeders\\NanoSeeder. The disabled initial catalog uses categories and products. Nano settings map service keys to IDs and weekly tentative slots. Dashboard organization (2026-12-31, source based on e2f36705): the Nano tab in general settings manages availability, coverage, payment methods, contact messages and photo limits. Nano category and product routes use the standard category and product controllers, tables and forms with a fixed type. Catalog screens use sidebar navigation and table filters. Sidebar links open the standard catalog routes with type=clothes, type=sales or type=nano, which also scope AJAX data and counters. Legacy typed GET paths redirect. Product show and edit use the stored type in the URL and keep the matching sidebar group active. 2026-12-31: Nano uses category_date_times, managed through the shared delivery slot forms. Migration copies the previous 14-day window. Client slots match the address city and service category; the preferred time is tentative. Inspection, quotes and execution remain in dashboard.nano.index. See [mobile integration](../handoffs/nano-mobile.md).
- NanoWorkflow saves original data separately from versioned order_quotes. NanoCheckout binds a payment to one current quote. PaymentGatewayController routes verified nano_payment settlement back to NanoCheckout. OrderObserver records purchase at fully paid completion, with service metadata in AnalyticsOutboxService. Customer funnel events go through CheckoutAnalyticsController.
- NanoBalances reserves wallet and points until settlement. The scheduler runs nano:expire-unused every five minutes for unsubmitted links aged 15 minutes. Submitted attempts stay locked until verified. For a missing invoice ID, match the dashboard reference in MyFatoorah and run `php artisan nano:verify-invoice <reference> <invoice-id>`. Only verified amounts, currency and references can settle. Monitor pending attempts beyond the regular reconciliation window.
- Local verification on isolated SQLite covered dashboard rendering, catalog, schedule edits, quote safety, wallet, points, mixed payments, expiry, simulated gateway recovery and mocked GA4/Branch delivery. No production verification, provider sends or Flutter build.

## Mobile checkout funnel telemetry (2026-12-22)

- `POST /api/client/analytics/checkout-events` is in the authenticated active client API group, accepts one validated event per request and is rate-limited to 60 requests/minute. It is idempotent by client-generated `event_id`; reusing an ID for a different user, checkout or event returns 409.
- `checkout_events` stores the authenticated user, `checkout_id`, event metadata and server timestamp. Allowed app events include service/cart, checkout-step, address, coverage, slot, payment and submit events; coverage status and coarse location-permission state are validated fields. The server also records `order_created` and safe `order_create_failed` categories. Rows older than 90 days are pruned daily.
- After a mobile order commits, the server writes `order_created` linked by `checkout_id` when that optional UUID is included in `analytics_context`; request/business validation and order processing failures are recorded without raw error text. Older app versions remain compatible and create orders without a correlated event. `order_created` means order creation, not successful payment settlement.
- Customer address APIs are registered in `packages/core/users/src/routes/api.php`. `POST /api/client/orders/update-order` returns `coverage_info` and slots. In `packages/core/info/src`, authenticated `POST /api/coverage-notifications/subscribe` resolves an owned address or area IDs and calls `CoverageNotificationService::subscribe`. City and district observers include activation hooks. Source inspected 2026-12-23 at `54cf33a8` plus local changes. Production delivery unverified. See `docs/handoffs/mobile-checkout-follow-up-ar.md`.
- The mobile handoff contract and event timing are in `docs/handoffs/mobile-checkout-analytics.md`. Flutter wiring and production migration/event delivery are pending. Source and whitespace checks only; PHP runtime verification was not available in the shell.

Cancellation analytics (working tree based on `75f66ae4`, 2026-12-09): the admin cancellation path passes the amount actually returned by wallet and point operations to `AnalyticsOutboxService`. A refund uses the original destination and transaction ID and waits for its purchase acknowledgement. Branch receives confirmed full and bounded partial returns as `ORDER_REFUND` custom events without positive revenue. GA4 receives full returns. GA4 partial returns still require a net item allocation. Focused isolated transport tests passed. The real GA4 validation endpoint accepted synthetic purchase and refund payload shapes for iOS and Android. It does not establish ingestion into a live property or partner postbacks.

OTP delivery (working tree based on `b5159b6`, 2026-12-08): mobile login and resend normalize the configured channels and save the current code and notification in a transaction before dispatch. A single authentication request configured for both WhatsApp and SMS uses the existing WhatsApp-to-SMS fallback once. Provider results for authentication are summarized without raw response or exception text. The client response retains the legacy fields and does not name the channel. Local tests use fake HTTP; actual provider receipts are unverified.

Delivery pricing (working tree based on `1527ee4`, 2026-12-08): mobile create stores the submitted fee, including zero, for new orders with a checkout fee. Admin recalculation preserves that fee and any manually updated fee. New dashboard orders and mobile fast orders use the preview resolver for category, city and district when items are priced, with the global setting as a fallback and the post-coupon product subtotal as the threshold basis. Company delivery remains free. Orders without pricing metadata continue through the legacy global rule. The API still accepts the fee submitted by mobile. Local SQLite tests use the real create/recalculation methods and cover free/paid fees, district thresholds and manual overrides. Production and deployed app behavior have not been verified.

Wallet charge recovery test (working tree based on `1527ee4`, 2026-12-08): an isolated test now uses the real wallet charge service and observer with a simulated verified MyFatoorah result, confirming that two recovery calls create one ledger credit at the stored package snapshot value. Test fixtures include the payment tracking columns from the existing migration. This does not verify a real gateway or a production transaction.

Pending payment recovery (working tree based on `1f3a1f7`, 2026-12-08): `payments:reconcile-pending` periodically examines at most 25 pending MyFatoorah invoices from the last 48 hours, at least five minutes old, with a 15-minute cache throttle per transaction. It only settles a `Paid` response after `PaymentResultVerifier` validates reference, invoice, amount and SAR, under a row lock through the existing payment effects. Pending, failed and unverified responses are not changed by this job; invoices without a saved gateway ID or older than the window are not covered. Isolated tests use fake gateway and SQLite; scheduling, provider responses and production settlement are unverified.

Recalculation threshold guard (working tree based on `1f3a1f7`, 2026-12-08): admin `reCalcOrder` no longer treats a missing, non-numeric or negative `free_delivery` setting as a valid free threshold; mobile preview likewise rejects negative thresholds. An explicit zero remains valid, and the company exemption remains. Isolated SQLite tests cover missing and configured thresholds. This does not unify area rules or wallet handling with mobile preview, and has not been verified in production.

Mobile source inspected (working tree based on `75aff5a`, 2026-12-07): the user supplied a separate Flutter checkout and explicitly requested notes only, with no mobile edits; observations are in `docs/handoffs/mobile-delivery-analytics-observations.md`. Bill preview currently sends the post-wallet total in one path, and some date screens submit product IDs as category IDs. The API product resource now adds an integer/null `category_id` locally. Actual deployed app behavior and compatibility remain unverified.

Optional order analytics and sender safety (working tree based on `c2c90bf`, 2026-12-07): the mobile order request normalizes Branch booleans and drops the entire optional `analytics_context` if its validated shape is invalid; normal order/payment validation is unchanged. The analytics outbox stores a generic transport error instead of exception text that could expose credentials, while retaining safe HTTP status errors. Isolated tests cover invalid/valid context, sender retries, blocked purchases and financial snapshot reconciliation; real app and analytics-provider behavior remain unverified.

Preview delivery pricing: mobile and gift previews compare the `order_total` sent by the app, with the area threshold falling back to the global setting when null. Wallet and point changes made after the app's quote do not cause a new quote in the inspected Flutter source. During server recalculation of a fast or dashboard order, wallet and points remain forms of payment and do not reduce the threshold basis.

Source inspected: 2026-11-10 at `5ef4bfa33270d936d9a6550428cb8452ac047174`.
Source findings below are not a live-order verification.

## Neighborhood slot exclusions (2026-12-01)

- Production check (2026-12-05, revision `cee9f4d`): the user reported the exclusions table migration completed and confirmed the table exists. The district merge retained the four canonical IDs, and counts of address, map point, order and profile references matched the pre-merge counts. The admin workflow and mobile booking behavior remain unverified on production.

- Dashboard route `dashboard.district-slot-exclusions.*` manages recurring exclusions by district, normalized order type and exact slot start/end time. The management list groups a neighborhood/type together, filters by city, neighborhood, order type and time, and supports adding or editing multiple neighborhoods and periods in one save. The Arabic page follows the existing admin list/table controls and labels the rule as excluded delivery periods by neighborhood.
- `CategoryDateTimesService::getDateTimes` filters matching exclusions from the mobile slot response for the addressed neighborhood. `OrdersService::createOrder` checks receiving, delivery and execute selections again, so a direct API payload cannot book an excluded slot. The same rule therefore applies to pickup and delivery (and execute where supplied). It is district-wide and repeats daily; it does not vary by date or product category.
- Storage is `district_slot_exclusions`, model `Core\Categories\Models\DistrictSlotExclusion`. Its migration must run before the feature is available. Production behavior has not been checked.
- Source inspected at `508fb10` plus working changes. Local check: JSON parsing and `git diff --check`; PHP lint and runtime checks were unavailable because PHP is not installed in the current shell. No production verification.

## Gift recipient account lookup (2026-11-29)

- The admin summary shows gift fields (`order_for`, recipient name/phone, address request and sender identity hiding) in a separate full-width table below both order and client details for every `sales` order, including blank/null values. `me` and `other` have Arabic/English labels instead of raw enum strings. False/null values are shown distinctly; database defaults still mean the page cannot prove whether such a value was explicitly sent by the app. Existing item customizations and card notes appear in the order-items view. On mobile, the gift table uses the existing compact facts-card layout, and its field labels/status text use a neutral dark color.
- Recipient phones are checked against non-deleted users with the `client` role. Matching considers the entered phone, digits-only form, a leading `00` international prefix, a leading national `0`, and the national number parsed from an explicit international number. A match distinguishes the ordering customer from another registered customer; no match is described as no matching account for the supported formats.
- Implementation inspected at source revision `a5662a84d11657abd72650053c77a49f0dd9ba8c` plus working changes. Local verification: PHP syntax check, translation JSON parsing, mobile CSS selector review and Git whitespace check; PHPUnit could not run because available PHP is 8.3.30 while installed Composer dependencies require PHP >= 8.4.1. No real-device/mobile-browser or production-order verification was performed.

## Choose the creation path first

| Origin | Route definition | Handler and validation |
| --- | --- | --- |
| Customer mobile API | `packages/core/orders/src/routes/api.php`, POST `/api/client/orders` | `Controllers/Api/Client/OrdersController.php::createOrder`, `Requests/Api/CreateOrderRequest.php` |
| B2B portal | `packages/core/b2b/src/routes/web.php`, localized POST `/business/order` | `Controllers/FrontEnd/DashboardController.php::orderStore`, `Requests/FrontEnd/OrderRequest.php` |
| Admin dashboard | `packages/core/orders/src/routes/dashboard.php` | `Controllers/Dashboard/OrdersController.php::store`, `Requests/OrdersRequest.php`, service `storeOrder` |
| Scheduled requests | `packages/core/orders/src/Commands/CreateScheduledOrders.php` | Read scheduler data preparation and its call into order services |

Paths in the handler column are relative to the package's `src/` directory.
The order package's `Providers/RouteServiceProvider.php` adds the API prefix and registers its own web/dashboard routes.

## Follow data through the boundary

1. API `CreateOrderRequest::prepareForValidation` normalizes incoming fields before the controller calls `$request->validated()`.
2. API controller calls `OrdersService::createOrder`. The B2B controller calls the same service but has different input preparation; changing B2B code does not fix mobile request normalization.
3. `OrdersService::createOrder` assembles `note` and creates the order. Inspect `Models/Order.php` for fillable/casts and `Observers/OrderObserver.php` for side effects; the service alone is not the full behavior.
4. Admin notes display comes from `packages/core/orders/src/resources/views/pages/orders/inc/summary.blade.php`, using `$order->note`.
5. `packages/core/orders/src/DataResources/Api/Client/Order/OrderDetailsResource.php` exposes `note` from `$this->note` and the legacy key `nots` from `$this->desc`. Verify model/schema behavior and actual response values before assuming both attributes are stored or equivalent. Flutter consumption is unknown in this repository.

## Fast-order regression to remember

Observed user report: service type appeared when the customer left notes empty, but disappeared when a note was supplied.
The relevant API condition formerly copied `service_type` into `desc` only when `desc` was empty. At the inspected revision it combines the mapped service label with customer `desc` and avoids duplication when the note equals the raw or mapped service type.

For future changes, cover the behavior with and without customer notes, missing service type, identical label/code, and any client that already supplies a combined string. Follow the final `note` through service and API output. Prior conversation claims about deployment caches or which mobile field is displayed were not established by runtime evidence.

The B2B portal has separate note composition in `DashboardController::orderStore`. Its form is `packages/core/b2b/src/resources/views/web/partials/modals.blade.php`; submission is in `public/client/js/main.js`. Inspect these only when the reported source is the business portal.

## Related sensitive flows

### Wallet transaction route validation (2026-11-11)

- `packages/core/wallet/src/routes/dashboard.php` constrains wallet transaction group `{id}` parameters to digits. Previously arbitrary text reached `WalletTransactionsController::show` and `WalletTransactionsService::get(int $id)`, producing TypeError instead of rejecting the URL.
- `tests/Feature/Audit/WalletTransactionRoutesTest.php` verifies numeric IDs, rejection of nonnumeric IDs and preservation of static routes such as stats/search/export in the isolated application. The reported production alert identifies the typed method but omits the actual ID and exception message; its exact triggering URL remains unknown.

### Dashboard mobile column order (2026-11-11)

- Dashboard tables are defined in `packages/core/admin/src/resources/views/pages/index.blade.php`. `arrangeMobileOrderColumns` in `public/control/js/custom/datatable/table.js` reorders headers before DataTables derives its data columns.
- Below 768px, dashboard pickup date/time follow `type`, immediately followed by delivery date; `actions` sorts after all other columns, including unlisted fields. The orders-list and desktop ordering are unchanged by this dashboard-specific adjustment.
- Local verification: JavaScript syntax and execution against all eight dashboard header definitions, including repeated initialization and desktop no-op. No live mobile-browser verification.

### Points conversion (2026-11-11, baseline `30a9fc6` plus working changes)

- The legacy setting `riyal_per_point_redeem` holds points per SAR: production output supplied by the user showed `100` in both database and cache, with minimum `1000`. Thus 1000 points redeem for SAR 10. Do not invert the setting or change its API key.
- `PointsRedemptionService::valueInRiyals` divides points by this setting, rounds to halalas and guards nonpositive rates. Both redemption validation and `OrdersService::fastPaymentCardAmount` use it. The previous multiplication rejected valid redemptions and omitted their value from card quotes.
- Local verification: `tests/Feature/Audit/PointsRedemptionTest.php` uses isolated in-memory SQLite and unsaved order/user models. Seven cases cover conversion, card quote with wallet, exact settlement, over-redemption, zero rate, insufficient balance and minimum points. Multiplication reproduced failures; division passed. This does not establish deployment or a successful customer checkout.

- Payments: `packages/core/payment-gateways/src` and `packages/core/wallet/src`; order payment math is in `packages/core/orders/src/Support/OrderPaymentMath.php`.
- Status transitions: inspect order service, observers and driver/technical controllers together.
- Event payloads: `Services/AnalyticsOutboxService.php` and `Services/PurchasePayloadBuilder.php` in the orders package.
- Ownership: API order-detail routes use `Middleware/EnsureClientOwnsOrder.php`; inspect authorization when changing query or lookup behavior.
