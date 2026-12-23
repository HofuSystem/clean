# CleanStation checkout journey handoff

Status: backend event API and local order outcome capture are implemented in the
working tree. Flutter is not changed. The backend migration has not been run in
production and no mobile request has been verified against it.

## What the backend already provides

- Authenticated customer address routes: `GET /api/client/addresses` lists the
  signed-in customer's saved addresses; `POST /api/client/addresses` saves an
  address and returns its ID and city/district fields. The returned address
  resource includes `is_default`.
- `POST /api/client/orders/update-order` accepts `address_id` and `type` (with
  optional `category_id`). It returns `dates`, `receiver_dates`,
  `delivery_dates`, and `coverage_info` containing `is_covered`, `status`, area
  IDs, localized title/message/button text and `action_type`.
- Coverage statuses currently returned by source are `covered`,
  `not_covered_yet` and `temporarily_stopped`. The action types for the two
  unavailable states are `notify_on_expansion` and `notify_on_resume`.
- The existing authenticated `POST /api/coverage-notifications/subscribe`
  accepts the selected customer's `address_id` and `type` (`resume` or
  `expansion`). See `mobile-checkout-follow-up-ar.md` for mobile changes.
- Order submission validates address IDs and selected dates/times. It also
  rechecks configured district/slot exclusions; the app must handle a 422 and
  refresh available slots instead of assuming a previously shown slot remains
  bookable.

## Telemetry endpoint

Send one non-blocking request for each event:

```http
POST /api/client/analytics/checkout-events
Authorization: <existing Sanctum client token>
Content-Type: application/json
```

```json
{
  "event_id": "unique UUID; reuse for retries",
  "checkout_id": "stable UUID for one shopping/checkout journey",
  "event_name": "coverage_checked",
  "order_mode": "normal",
  "main_section": "laundry",
  "platform": "android",
  "city_id": 1,
  "district_id": 12,
  "coverage_status": "covered",
  "location_permission": "granted",
  "cart_value": 42.50,
  "cart_item_count": 4,
  "block_reason": null,
  "checkout_step": "address",
  "payment_method": null
}
```

Allowed app events: `service_viewed`, `cart_item_added`, `view_cart`,
`begin_checkout`, `checkout_step_viewed`, `address_add_started`,
`address_saved`, `coverage_checked`, `slot_selected`, `add_shipping_info`,
`add_payment_info`, `checkout_blocked` and `checkout_submit`.

Allowed `coverage_status`: `covered`, `not_covered_yet`,
`temporarily_stopped`. Allowed `location_permission`: `granted`, `denied`,
`restricted`, `not_requested`. Block reasons include `outside_service_area`,
`coverage_paused`, `location_permission_denied`, `gps_disabled`,
`invalid_location`, `address_not_found`, `no_pickup_slot` and
`no_delivery_slot` (also `minimum_order_not_met`, `payment_issue` and `unknown`).
Allowed checkout steps are `cart`, `address`, `slot`, `payment` and `submit`.

The endpoint derives `user_id` and event time on the server, takes app version
from the existing `app_version` request header, and rate-limits to 60 requests
per minute. Reusing `event_id` for the same user, checkout and event is
idempotent; conflicting reuse returns 409. Telemetry errors must never block
the customer flow. Do not send name, phone, exact coordinates, address text,
payment response bodies, or product descriptions.

## Event timing requested from Flutter

1. `service_viewed`: when a service detail relevant to ordering is shown.
   Avoid emitting repeated events on every rebuild.
2. `cart_item_added`: only after the cart actually accepts the item.
3. `view_cart`: when the cart screen is visible; `begin_checkout` when the
   customer enters checkout.
4. `checkout_step_viewed`: on first display of address, slot or payment step.
5. `address_add_started`: when the customer taps the add-address action.
   `address_saved`: after `POST /api/client/addresses` succeeds, with area IDs
   only. For customers with no saved address, show a clear path to the existing
   address form and return them to checkout after a successful save.
6. After calling `POST /api/client/orders/update-order`, send
   `coverage_checked` with the response status and area IDs. If progress is
   blocked, send `checkout_blocked` with a reason and step. Do not infer a
   location failure when permission was never requested; report the actual
   permission result.
7. `slot_selected` after a slot is selected and `add_shipping_info` only after
   the required address and slot are accepted. On order API 422, show the
   returned field error and refresh slots if the server says the slot is no
   longer available.
8. `add_payment_info` when payment method is selected; `checkout_submit`
   immediately before `POST /api/client/orders`.
9. Include `analytics_context.checkout_id` in the order request. The server
   writes `order_created` after commit, or `order_create_failed` with a safe
   failure category. The app must not send either server-owned event.

Keep existing Firebase/GA4/Branch events and their current meanings. These
backend events are supplemental diagnostics. `order_created` is not proof that
payment settled.

## Android investigation from the report

The report shows a large Android/iOS conversion gap in a small, short window.
Treat it as a test lead, not a confirmed Android defect. Reproduce the same
checkout with Android accounts that have an address and accounts with none;
test location allowed, denied and GPS disabled; compare address save, coverage
status, returned slots, 422 responses and order creation. Record device OS/app
version and event IDs, never customer contact details or exact coordinates.

## Metrics and limits

The event table is intended to compare client steps with backend order creation.
It cannot by itself reconcile GA4 totals or explain missing events from app
versions that do not call the endpoint. Keep source, date range, timezone,
unique-user/session definition and partial-day status aligned before comparing
numbers. The report's GA4 and ordered-funnel totals need the source exports and
event definitions to reconcile.

Rows older than 90 days are scheduled for pruning. For a daily step summary:

```sql
SELECT event_name,
       COUNT(*) AS event_rows,
       COUNT(DISTINCT checkout_id) AS journeys
FROM checkout_events
WHERE created_at >= '2026-12-22 00:00:00'
  AND created_at <  '2026-12-23 00:00:00'
GROUP BY event_name
ORDER BY event_name;
```

For blocked checkout reasons:

```sql
SELECT checkout_step, block_reason, coverage_status,
       COUNT(DISTINCT checkout_id) AS journeys
FROM checkout_events
WHERE event_name = 'checkout_blocked'
  AND created_at >= '2026-12-22 00:00:00'
  AND created_at <  '2026-12-23 00:00:00'
GROUP BY checkout_step, block_reason, coverage_status
ORDER BY journeys DESC;
```

## Release and acceptance sequence

1. Deploy backend changes and run `php artisan migrate --force` before the app
   sends new fields/events.
2. Mobile implements the event calls and no-address screen flow above without
   blocking checkout on analytics failures.
3. Verify iOS and Android: saved/new address, covered area, outside coverage,
   temporarily paused area, location denied/GPS disabled, unavailable slot,
   successful submission and validation failure.
4. Confirm one journey ID links events to server `order_created` or
   `order_create_failed`, and duplicate retries do not create duplicate rows.
5. Verify the existing subscription with a non-default address and check
   pending registration separately from actual notification delivery.

## Verification boundary

Source paths and current contracts were inspected in the Laravel repository on
2026-12-22. This is not production verification. PHP runtime checks, migration,
mobile integration, notification subscription, and live GA4 reconciliation are
not confirmed.
