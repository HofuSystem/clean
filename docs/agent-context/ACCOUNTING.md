# Accounting API

2026-12-29, base 75f6a137. AccountingAccountFilter reads settings.testing_accounts on each data request before pagination. Excludes direct users, test-owned companies, related orders including soft-deleted parents, linked wallet/point movements and shared checkout references. Unlinked costs and daily totals are unchanged. After account reclassification reconcile a full snapshot downstream. Locally verified with isolated AccountingApiTest fixtures, no production verification.

2026-12-29, working tree based on 75f6a137. FinancialsServiceProvider registers routes/accounting.php outside the mobile middleware group. HTTPS GET /api/v1/accounting/{resource?} uses AccountingAccess with a dedicated expiring credential in config/accounting.php. AccountingCatalog allowlists 17 feeds. AccountingController reads raw rows including soft deletes, paginates by id and supports inclusive since polling. No database migration or background worker. See docs/accounting/OPERATIONS.md and docs/accounting/client/README.md for rollout and limitations.

Local verification used tests/Feature/Audit/AccountingApiTest.php on isolated SQLite fixtures for access, history, polling and OpenAPI field parity. Fixtures do not establish deployed schema compatibility. Run accounting:check-schema on target before enabling. Production access, load and reconciliation unverified.
