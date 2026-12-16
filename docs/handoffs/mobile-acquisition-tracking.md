# Mobile handoff: acquisition tracking

## Endpoint

After a successful account registration and after the app has an authenticated client session, send one JSON request to:

```text
POST /api/user/acquisition
```

Use the app's existing API base URL and authenticated HTTP client. The endpoint identifies the customer from the auth token; do not include a `user_id` in the request.

## Request body

```json
{
  "acq_source": "<Branch ad partner, first-touch ~channel, or organic>",
  "acq_campaign": "<Branch campaign or null>",
  "acq_platform": "ios",
  "acq_raw": {
    "last_attributed_touch_data": {},
    "first_referring_click_data": {}
  }
}
```

The example's two Branch objects stand in for the complete response; send the actual fields and values returned by the SDK.

- Call this after `Tracking.registration()` completes for the successful registration.
- Set `acq_source` from Branch's last-attributed-touch advertising partner name when available. Otherwise use the first-touch `~channel`; if neither exists, send `organic`.
- Set `acq_campaign` from Branch's campaign value, or `null` when absent.
- Set `acq_platform` to exactly `ios` or `android`.
- Put the complete Branch attribution response in `acq_raw`; the server stores `acq_at` itself.
- Send the request without blocking or failing the registration flow. If it fails due to connectivity, retry later with the same values.

## Response and retries

First successful capture returns:

```json
{"status":"success","captured":true}
```

If this user already has a source, the endpoint preserves the original values and returns `captured: false`. Treat that as an idempotent success, not an error. The server stores at most one acquisition row per user.

## Scope

This note covers only the authenticated acquisition upload after registration. Web store buttons and web GTM setup are handled separately.
