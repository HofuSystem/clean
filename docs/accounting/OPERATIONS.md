# Accounting API rollout (internal)

Only distribute client/. The integration is off by default. One credential grants read access to all 17 feeds including costs and daily bank balances. No dashboard account or Sanctum token is needed. Confirm recipient and scope. Use separate keys per environment.

1. Deploy the code through the usual Git workflow. Verify PHP dependencies and package discovery. Check that HTTPS reaches Laravel securely, Authorization is forwarded, APP_DEBUG=false, APP_KEY is configured and server time is correct. Do not trust arbitrary forwarded headers. Exclude authorization headers and response bodies from proxy logs and monitoring.
2. Refresh route cache if used. Run `php artisan route:list --path=api/v1/accounting` and `php artisan accounting:check-schema`. Resolve missing columns before enabling. This check reads metadata only. Review plans on large tables for created_at, updated_at and deleted_at predicates. Measure database load before enabling frequent polling. No indexes or schema changes are installed here.
3. Generate a secret once on a private terminal without session logging. This prints the client secret and two server settings. Never commit the output.

```sh
php -r '$t="csacct_".bin2hex(random_bytes(32)); echo $t,PHP_EOL,"ACCOUNTING_TOKEN_SHA256=",hash("sha256",$t),PHP_EOL,"ACCOUNTING_EXPIRES_AT=",time()+90*86400,PHP_EOL;'
```

4. Put only ACCOUNTING_TOKEN_SHA256 and ACCOUNTING_EXPIRES_AT (Unix seconds) in the server secret configuration. Refresh cached config with `php artisan config:cache` if applicable and restart persistent application processes. Test HTTPS without a key (401), then the catalog and each feed with limit=1 in a protected client. Inspect the audit log for status and resource. Do not paste production responses in tickets.
5. Give the integration maintainer the verified HTTPS base URL and client zip, then transfer only the first line through a separate secret manager. Pilot a closed period against source totals including refunds and wallet payments. Review differences before posting. Agree the polling interval and schedule a full rescan. No scheduler or webhook is installed.
6. Revoke by removing the hash and refreshing configuration and workers. Test that the previous credential receives 401. Rotate before expiry by replacing both settings and updating the client in a coordinated window. APP_KEY rotation changes payment_ref. Persist associations by resource and row ID.
