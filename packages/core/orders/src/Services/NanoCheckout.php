<?php

namespace Core\Orders\Services;

use Core\Coupons\Models\Coupon;
use Core\Orders\Models\Order;
use Core\Orders\Models\OrderQuote;
use Core\PaymentGateways\Models\PaymentTransaction;
use Core\PaymentGateways\Services\MyFatoorahService;
use Core\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NanoCheckout
{
    public function __construct(private NanoCatalog $catalog, private NanoWorkflow $workflow, private NanoBalances $balances) {}

    public function approve(User $client, int $id, array $data, bool $preview): array
    {
        return DB::transaction(function () use ($client, $id, $data, $preview) {
            $user = User::whereKey($client->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereType('nano')->whereClientId($user->id)->lockForUpdate()->findOrFail($id);
            $quote = $order->nanoQuote;
            abort_unless($quote && $quote->id === (int) $data['quote_id'], 409);
            if (in_array($quote->state, ['paying', 'paid'])) {
                return $quote->checkout + ['state' => $quote->state];
            }
            abort_unless($order->status === 'awaiting_approval' && $quote->state === 'open', 409);
            abort_if($quote->execute_at <= now('Asia/Riyadh')->toDateTimeString(), 409, 'A new execution time is required');
            $method = $data['method'];
            $enabled = $this->catalog->settings()['methods'];
            abort_unless(in_array($method, $enabled, true), 422);
            $coupon = null;
            $discount = 0;
            if (! empty($data['coupon_code'])) {
                $coupon = Coupon::findMatching('manual', $data['coupon_code'], $user->id, 'nano',
                    array_column($quote->lines, 'product_id'), $quote->gross)->lockForUpdate()->first();
                if (! $coupon || ! in_array($coupon->type, ['value', 'percentage']) ||
                    ($coupon->payment_method && $coupon->payment_method !== $method)) {
                    throw ValidationException::withMessages(['coupon_code' => 'Coupon unavailable']);
                }
                $discount = $coupon->type === 'percentage' ? $quote->gross * $coupon->value / 100 : $coupon->value;
                $discount = round(max(0, min($quote->gross, $discount, $coupon->max_value ?? $quote->gross)), 2);
            }
            $total = round($quote->gross - $discount, 2);
            $checkout = ['quote_id' => $quote->id, 'gross' => $quote->gross, 'discount' => $discount, 'total' => $total,
                'method' => $method, 'tax' => round($total - $total / 1.15, 2), 'coupon_code' => $coupon?->code];
            $checkout += $this->balances->split($user, $order, $total, $data, $enabled);
            if ($preview) {
                return $checkout;
            }
            abort_if((int) round($data['expected_total'] * 100) !== (int) round($total * 100), 409, 'Price changed');
            if ($method === 'card' && ($checkout['wallet_amount'] || $checkout['points_amount'])) {
                abort_unless(isset($data['expected_card_amount']) && round((float) $data['expected_card_amount'], 2) === $checkout['card_amount'], 409, 'Payment split changed');
            }
            $this->balances->reserve($user, $order, $quote, $checkout);
            // Reserve the coupon in the same transaction as the payment attempt.
            $order->update(['coupon_id' => $coupon?->id, 'total_coupon' => $discount,
                'coupon_data' => $coupon ? json_encode($coupon->only(['code', 'type', 'value', 'max_value'])) : null]);
            if ($checkout['card_amount'] > 0) {
                $url = app(MyFatoorahService::class)->createTransaction($checkout['card_amount'], $id, ['quote_id' => $quote->id], $user->id, 'nano_payment');
                $checkout['start_by'] = now()->addMinutes(self::START_MINUTES)->toIso8601String();
                $checkout['payment_url'] = $url;
            }
            $quote->update(['state' => 'paying', 'checkout' => $checkout, 'accepted_at' => now()]);
            if ($checkout['card_amount'] == 0) {
                $this->settle($order, $quote, $user, null);
            }

            return $checkout + ['state' => $quote->state];
        });
    }

    public const START_MINUTES = 15;

    public function unused()
    {
        return PaymentTransaction::where('for', 'nano_payment')->where('stage', 'nano_payment')
            ->whereNull('gateway_transaction_id')->where('status', 'pending');
    }

    public function claim(int $id): bool
    {
        return $this->unused()->whereKey($id)->where('created_at', '>', now()->subMinutes(self::START_MINUTES))
            ->update(['stage' => 'nano_submitted']) === 1;
    }

    public function expireUnused(int $id): void
    {
        DB::transaction(function () use ($id) {
            $transaction = $this->unused()->where('created_at', '<=', now()->subMinutes(self::START_MINUTES))
                ->lockForUpdate()->find($id);
            if ($transaction) {
                $this->gateway($transaction, false);
                $transaction->update(['status' => 'canceled', 'failure_reason' => 'nano_not_started']);
            }
        });
    }

    /** Called inside the locked payment transaction. */
    public function gateway(PaymentTransaction $transaction, bool $paid): void
    {
        $data = json_decode($transaction->request_data, true, 512, JSON_THROW_ON_ERROR);
        $user = User::whereKey($transaction->user_id)->lockForUpdate()->firstOrFail();
        $order = Order::whereType('nano')->whereClientId($user->id)->lockForUpdate()->findOrFail($transaction->order_id);
        $quote = $order->nanoQuote;
        if (! $quote || $quote->id !== $data['quote_id'] || $quote->state !== 'paying'
            || basename($quote->checkout['payment_url'] ?? '') !== $transaction->transaction_id
            || (int) round($quote->checkout['card_amount'] * 100) !== (int) round($transaction->amount * 100)) {
            abort_if($paid, 409, 'Unmatched Nano payment');

            return;
        }
        if ($paid) {
            $this->settle($order, $quote, $user, $transaction);
        } else {
            $this->balances->resolve($user, $order, $quote, false);
            $quote->update(['state' => 'open', 'checkout' => null, 'accepted_at' => null]);
            $order->update(['coupon_id' => null, 'coupon_data' => null, 'total_coupon' => 0]);
        }
        app(AnalyticsOutboxService::class)->record($paid ? 'payment_succeeded' : 'payment_failed', $order, [
            'payment_method' => 'online_card', 'amount' => (float) $transaction->amount,
        ], 'payment:'.$transaction->id);
    }

    private function settle(Order $order, OrderQuote $quote, User $user, ?PaymentTransaction $transaction): void
    {
        $total = (float) $quote->checkout['total'];
        $method = $quote->checkout['method'];
        abort_unless($order->status === 'awaiting_approval' && ! $order->transactions()->exists(), 409);
        $order->update(['order_price' => $quote->gross, 'total_price' => $total, 'is_admin_accepted' => true,
            'pay_type' => $method === 'card' ? 'card' : 'wallet', 'transaction_id' => $transaction?->transaction_id,
            'wallet_used' => $quote->checkout['wallet_amount'] > 0, 'points_used' => $quote->checkout['points_amount'] > 0,
            'points_amount' => $quote->checkout['points_amount'],
            'online_payment_method' => $transaction?->payment_method]);
        foreach ($quote->lines as $line) {
            $order->items()->create([
                'product_id' => $line['product_id'], 'quantity' => $line['quantity'],
                'product_price' => $line['unit_price'], 'product_cost' => 0,
                'width' => $line['width'] ?? $line['area'], 'height' => $line['height'] ?? ($line['area'] ? 1 : null),
                'product_data' => json_encode(['id' => $line['product_id'], 'type' => 'nano', 'name' => $line['ar']] + $line, JSON_THROW_ON_ERROR),
            ]);
        }
        $address = $order->nanoDetail->original['address'];
        $order->orderRepresentatives()->create([
            'type' => 'technical', 'date' => substr($quote->execute_at, 0, 10), 'time' => substr($quote->execute_at, 11),
            'to_time' => $quote->execute_to, 'address_id' => $address['id'], 'lat' => $address['lat'] ?? null,
            'lng' => $address['lng'] ?? null, 'location' => $address['location'] ?? null,
        ]);
        if ($transaction) {
            $order->transactions()->create(['type' => 'card', 'amount' => $transaction->amount, 'transaction_id' => $transaction->transaction_id,
                'online_payment_method' => $transaction->payment_method, 'notes' => 'Nano '.$order->reference_id]);
        }
        $this->balances->resolve($user, $order, $quote, true);
        $order->refresh();
        abort_unless((int) round($order->paid * 100) === (int) round($total * 100), 422, 'Insufficient payment');
        if ($order->coupon_id) {
            app(AnalyticsOutboxService::class)->record('coupon_accepted', $order, [
                'discount_amount' => (float) $order->total_coupon, 'coupon_type' => $order->coupon_type,
            ], 'coupon-accepted');
        }
        $quote->update(['state' => 'paid']);
        $this->workflow->transition($order, 'confirmed', $user->id);
    }
}
