<?php

namespace App\Console\Commands;

use App\Support\Ga4AppEvents;
use Illuminate\Console\Command;
use Throwable;

class ValidateGa4Commerce extends Command
{
    protected $signature = 'analytics:validate-ga4 {platform : ios or android}';

    protected $description = 'Validate synthetic purchase and refund payloads using the GA4 validation endpoint';

    public function handle(): int
    {
        $platform = $this->argument('platform');
        if (!in_array($platform, ['ios', 'android'], true)) {
            $this->error('Choose ios or android.');
            return self::INVALID;
        }
        $stream = config('analytics.ga4.'.$platform);
        if (empty($stream['firebase_app_id']) || empty($stream['api_secret'])) {
            $this->error('GA4 app stream configuration is missing.');
            return self::FAILURE;
        }
        $commerce = [
            'app_instance_id' => bin2hex(random_bytes(16)),
            'transaction_id' => 'validation-only',
            'currency' => 'SAR',
            'value' => 100,
            'tax' => 15,
            'shipping' => 0,
            'items' => [['item_id' => 'validation-item', 'item_name' => 'Validation item', 'price' => 100, 'quantity' => 1]],
        ];
        $purchase = $commerce + [
            'schema_version' => 2, 'event_source' => 'backend', 'event_id' => 'validation-purchase',
            'main_section' => 'laundry_station', 'order_id' => 'validation-only',
            'order_type' => 'clothes', 'order_mode' => 'normal', 'city_id' => '2', 'app_version' => 'validation',
            'wallet_paid_amount' => 0, 'wallet_promo_amount' => 0, 'loyalty_points_used' => 0,
            'funded_wallet_used' => 0, 'promo_wallet_used' => 0, 'loyalty_value_used' => 0, 'unclassified_wallet_used' => 0,
        ];
        $refund = $commerce + [
            'schema_version' => 2, 'event_source' => 'backend', 'event_id' => 'validation-refund', 'refund_total_amount' => 115,
            'refund_type' => 'full',
        ];

        $valid = true;
        foreach (['purchase' => $purchase, 'refund' => $refund] as $event => $payload) {
            try {
                $response = Ga4AppEvents::send($stream, $event, $payload, now()->getTimestamp(), validate: true);
            } catch (Throwable) {
                $this->error($event.': Unable to contact GA4 validation.');
                return self::FAILURE;
            }
            $messages = $response->json('validationMessages');
            if (!$response->successful() || !is_array($messages)) {
                $this->error($event.': Unexpected response from GA4 validation (HTTP '.$response->status().').');
                return self::FAILURE;
            }
            if ($messages === []) {
                $this->info($event.': Valid payload.');
                continue;
            }
            $valid = false;
            foreach ($messages as $message) {
                $this->warn($event.' '.($message['fieldPath'] ?? '').' '.($message['validationCode'] ?? 'INVALID'));
            }
        }

        return $valid ? self::SUCCESS : self::FAILURE;
    }
}
