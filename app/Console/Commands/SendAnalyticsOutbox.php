<?php

namespace App\Console\Commands;

use App\Support\Ga4AppEvents;
use Core\Orders\Models\AnalyticsOutbox;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class SendAnalyticsOutbox extends Command
{
    protected $signature = 'analytics:send-outbox {--limit=100}';
    protected $description = 'Send ready GA4 and Branch events from the transactional analytics outbox';

    public function handle(): int
    {
        // Recover leases left behind by a process crash, then claim rows one by one
        // so overlapping workers cannot send the same event concurrently.
        AnalyticsOutbox::query()->where('status', 'sending')
            ->where(fn ($query) => $query->whereNull('locked_at')->orWhere('locked_at', '<', now()->subMinutes(10)))
            ->update(['status' => 'pending', 'locked_at' => null, 'available_at' => now()]);

        $ids = AnalyticsOutbox::query()->whereIn('destination', ['ga4', 'branch'])
            ->where('status', 'pending')
            ->where(fn ($query) => $query->whereNull('available_at')->orWhere('available_at', '<=', now()))
            ->orderBy('id')->limit(max(1, (int) $this->option('limit')))->pluck('id');

        foreach ($ids as $id) {
            $claimed = AnalyticsOutbox::query()->whereKey($id)->where('status', 'pending')
                ->update(['status' => 'sending', 'locked_at' => now()]);
            if ($claimed !== 1) {
                continue;
            }
            $row = AnalyticsOutbox::find($id);
            if (! $row) {
                continue;
            }
            $payload = $row->payload ?? [];
            $eventName = $payload['event_name'] ?? null;
            $platform = $payload['platform'] ?? null;

            if (! is_string($eventName) || $eventName === '') {
                $this->block($row, 'blocked_invalid_event', 'Event name is missing.');
                continue;
            }
            if ($row->destination === 'branch' && ! in_array($eventName, ['order_created', 'purchase', 'refund', 'b2b_lead_submit'], true)) {
                $this->block($row, 'blocked_branch_event_not_allowed', 'Event is outside the Branch allowlist.');
                continue;
            }
            if ($eventName === 'purchase' && (! isset($payload['value'], $payload['tax'], $payload['shipping'], $payload['items'])
                || ! array_key_exists('wallet_paid_amount', $payload)
                || ! array_key_exists('wallet_promo_amount', $payload)
                || ! array_key_exists('loyalty_points_used', $payload)
                || ! array_key_exists('funded_wallet_used', $payload)
                || ! array_key_exists('promo_wallet_used', $payload)
                || ! array_key_exists('loyalty_value_used', $payload))) {
                $this->block($row, 'blocked_financial_snapshot', 'Purchase requires a complete backend financial snapshot.');
                continue;
            }

            if ($eventName === 'refund') {
                $purchaseStatus = AnalyticsOutbox::query()
                    ->where('event_key', $payload['purchase_event_key'] ?? '')
                    ->where('destination', $row->destination)->where('order_id', $row->order_id)
                    ->where('event_name', 'purchase')->value('status');
                if (in_array($purchaseStatus, ['pending', 'sending'], true)) {
                    $row->update(['status' => 'pending', 'locked_at' => null, 'available_at' => now()->addMinutes(5)]);
                    continue;
                }
                $hasFullSnapshot = isset($payload['transaction_id'], $payload['value'], $payload['items']);
                $isBranchPartial = $row->destination === 'branch' && ($payload['refund_type'] ?? null) === 'partial'
                    && isset($payload['transaction_id'], $payload['refund_total_amount']) && $payload['refund_total_amount'] > 0;
                if ($purchaseStatus !== 'sent' || (!$hasFullSnapshot && !$isBranchPartial)) {
                    $this->block($row, 'blocked_financial_snapshot', 'Refund requires a sent purchase and reconciled refund amount.');
                    continue;
                }
                unset($payload['purchase_event_key']);
            }

            try {
                if ($row->destination === 'branch' && $eventName === 'b2b_lead_submit') {
                    $response = $this->sendBranchWebsiteLead($row, $payload);
                    if (!$response) {
                        continue;
                    }
                } elseif ($row->destination === 'ga4') {
                    $stream = config("analytics.ga4.{$platform}");
                    if (! in_array($platform, ['ios', 'android'], true)) {
                        $this->block($row, 'blocked_unsupported_platform', 'GA4 Measurement Protocol requires an iOS or Android app stream.');
                        continue;
                    }
                    if (empty($payload['app_instance_id'])) {
                        $this->block($row, 'missing_app_instance_id', 'The event has no app_instance_id.');
                        continue;
                    }
                    if (empty($stream['firebase_app_id']) || empty($stream['api_secret'])) {
                        $this->block($row, 'blocked_missing_config', 'GA4 Firebase app id or Measurement Protocol secret is missing.');
                        continue;
                    }
                    $response = Ga4AppEvents::send($stream, $eventName, $payload, ($row->created_at ?? now())->getTimestamp());
                } else {
                    $branchKey = config('analytics.branch.' . ($platform === 'ios' ? 'ios_key' : 'android_key'));
                    if (! in_array($platform, ['ios', 'android'], true) || empty($payload['developer_identity']) || empty($branchKey)) {
                        $this->block($row, 'blocked_branch_config', 'Branch requires an app key and internal developer identity.');
                        continue;
                    }
                    $standardPurchase = $eventName === 'purchase';
                    $customData = $payload;
                    unset($customData['schema_version'], $customData['event_name'], $customData['event_id'], $customData['developer_identity'], $customData['app_instance_id'], $customData['platform'], $customData['branch_first'], $customData['branch_latest'], $customData['user_id']);
                    if ($standardPurchase || $eventName === 'refund') {
                        unset($customData['items']);
                    }
                    $branchPayload = [
                        'branch_key' => $branchKey,
                        'name' => match ($eventName) {
                            'purchase' => 'PURCHASE',
                            'refund' => 'ORDER_REFUND',
                            default => 'ORDER_CREATED',
                        },
                        'user_data' => ['developer_identity' => $payload['developer_identity'], 'os' => $platform === 'ios' ? 'iOS' : 'Android'],
                        'custom_data' => ['schema_version' => 2, 'event_source' => 'backend', 'event_id' => $payload['event_id'] ?? $row->event_key, ...$customData],
                    ];
                    if (isset($payload['value']) && $eventName !== 'refund') {
                        $branchPayload['event_data'] = array_filter([
                            'transaction_id' => $payload['transaction_id'] ?? null, 'revenue' => $payload['value'],
                            'currency' => $payload['currency'] ?? 'SAR', 'shipping' => $payload['shipping'] ?? null,
                            'tax' => $payload['tax'] ?? null,
                        ], static fn ($value) => $value !== null);
                    }
                    if ($standardPurchase) {
                        $branchPayload['content_items'] = array_map(static fn (array $item) => [
                            '$content_schema' => 'COMMERCE_PRODUCT', '$canonical_identifier' => (string) ($item['item_id'] ?? ''),
                            '$product_name' => $item['item_name'] ?? 'Product', '$price' => (float) ($item['price'] ?? 0),
                            '$quantity' => (float) ($item['quantity'] ?? 0),
                        ], $payload['items'] ?? []);
                    }
                    $response = Http::acceptJson()->asJson()->timeout(10)->post(
                        'https://api2.branch.io/v2/event/' . ($standardPurchase ? 'standard' : 'custom'), $branchPayload
                    );
                }

                if (! $response->successful()) {
                    throw new \RuntimeException(ucfirst($row->destination) . ' returned HTTP ' . $response->status());
                }
                $row->update(['status' => 'sent', 'sent_at' => now(), 'locked_at' => null, 'attempts' => $row->attempts + 1, 'last_error' => null]);
            } catch (Throwable $exception) {
                $attempts = $row->attempts + 1;
                $deadLetter = ($row->created_at ?? now())->lte(now()->subHours(72));
                $row->update([
                    'status' => $deadLetter ? 'dead_letter' : 'pending', 'locked_at' => null, 'attempts' => $attempts,
                    'available_at' => $deadLetter ? null : now()->addMinutes(min(60, 2 ** min($attempts, 6))),
                    // Transport exceptions can include request URLs and API secrets.
                    'last_error' => preg_match('/^(GA4|Branch) returned HTTP [0-9]{3}$/', $exception->getMessage())
                        ? $exception->getMessage()
                        : 'Analytics transport or processing error.',
                ]);
                if ($deadLetter) {
                    report(new \RuntimeException("Analytics outbox dead-letter event {$row->id} ({$row->destination}/{$eventName})"));
                }
            }
        }

        return self::SUCCESS;
    }

    private function sendBranchWebsiteLead(AnalyticsOutbox $row, array $payload): ?Response
    {
        $key = config('analytics.branch.web_key');
        $fingerprint = $payload['browser_fingerprint_id'] ?? null;
        if (blank($key) || !is_string($fingerprint) || !preg_match('/^\d{1,32}$/D', $fingerprint)) {
            $this->block($row, 'blocked_branch_config', 'Branch website lead requires the web key and attribution identifier.');
            return null;
        }

        return Http::acceptJson()->asJson()->timeout(10)->post('https://api2.branch.io/v2/event/custom', [
            'branch_key' => $key,
            'name' => 'b2b_lead_submit',
            'user_data' => ['browser_fingerprint_id' => $fingerprint],
            'custom_data' => [
                'event_source' => 'backend',
                'event_id' => $payload['event_id'] ?? $row->event_key,
                'form_page' => 'b2b',
                'page_type' => 'b2b',
                'language' => ($payload['language'] ?? null) === 'en' ? 'en' : 'ar',
            ],
        ]);
    }

    private function block(AnalyticsOutbox $row, string $status, string $reason): void
    {
        $row->update(['status' => $status, 'locked_at' => null, 'last_error' => $reason]);
    }
}
