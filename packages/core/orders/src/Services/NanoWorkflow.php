<?php

namespace Core\Orders\Services;

use Core\Notification\Models\Notification;
use Core\Orders\Models\NanoDetail;
use Core\Orders\Models\Order;
use Core\Orders\Models\OrderAnalyticsContext;
use Core\Orders\Models\OrderQuote;
use Core\Users\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NanoWorkflow
{
    public const NEXT = [
        'pending_contact' => ['inspection_scheduled', 'awaiting_pricing', 'canceled'],
        'inspection_scheduled' => ['inspection_scheduled', 'awaiting_pricing', 'canceled'],
        'awaiting_pricing' => ['awaiting_approval', 'canceled'],
        'awaiting_approval' => ['awaiting_approval', 'confirmed', 'canceled'],
        'confirmed' => ['in_the_way'],
        'in_the_way' => ['started'],
        'started' => ['finished'],
    ];

    public function __construct(private NanoCatalog $catalog, private AnalyticsOutboxService $events) {}

    public function submit(User $client, array $data, array $photos): Order
    {
        return DB::transaction(function () use ($client, $data, $photos) {
            User::whereKey($client->id)->lockForUpdate()->firstOrFail();
            $fingerprint = hash('sha256', json_encode([
                $data['service'], $data['address_id'], $data['slot'], $data['items'],
                $data['note'] ?? null, $data['facades'] ?? null,
                array_map(fn ($file) => hash_file('sha256', $file->getRealPath()), $photos),
            ], JSON_THROW_ON_ERROR));
            $existing = NanoDetail::whereClientId($client->id)->whereRequestKey($data['request_key'])->first();
            if ($existing) {
                abort_unless($existing->original['fingerprint'] === $fingerprint, 409, 'Idempotency key already used');

                return Order::findOrFail($existing->order_id);
            }
            $config = $this->catalog->settings();
            $address = $client->addresses()->findOrFail($data['address_id']);
            $key = $data['service'];
            abort_unless($config['enabled'] && in_array($address->city_id, $config['cities']), 422, 'outside_service_area');
            $service = $this->catalog->services($config, false, $address->city_id)[$key] ?? abort(422);
            abort_unless(in_array($data['slot'], $this->catalog->slots($config, $key, $address->city_id), true), 422, 'Invalid preferred slot');
            if (count($photos) > $config['max_photos'] || ($key === 'thermal' && count($data['items']) !== 1)) {
                throw ValidationException::withMessages(['service' => 'Check attachments and service details']);
            }
            $lines = $this->catalog->lines($service, $data['items']);
            $order = Order::create([
                'type' => 'nano', 'reference_id' => 'N'.strtoupper(bin2hex(random_bytes(6))),
                'client_id' => $client->id, 'city_id' => $address->city_id, 'district_id' => $address->district_id,
                'status' => 'pending_contact', 'order_status_times' => ['pending_contact' => now()->toDateTimeString()],
                'note' => $data['note'] ?? null, 'order_price' => 0, 'delivery_price' => 0, 'total_price' => 0,
                'paid' => 0, 'hide_payment_option' => true, 'is_admin_accepted' => false,
            ]);
            $original = [
                'address' => $address->only(['id', 'name', 'description', 'location', 'lat', 'lng', 'city_id', 'district_id']),
                'slot' => $data['slot'], 'facades' => $key === 'thermal' ? (int) $data['facades'] : null,
                'lines' => $lines, 'estimate' => array_sum(array_column($lines, 'total')) ?: null,
                'photos' => array_map(fn ($photo) => $photo->store('nano/'.$order->id, 'local') ?: abort(500), $photos),
                'consent_at' => now()->toIso8601String(), 'fingerprint' => $fingerprint,
            ];
            NanoDetail::create(['order_id' => $order->id, 'client_id' => $client->id, 'request_key' => $data['request_key'],
                'service' => $key, 'original' => $original, 'history' => [['status' => $order->status, 'at' => now()->toIso8601String()]]]);
            if ($context = $data['analytics_context'] ?? null) {
                if (isset($context['checkout_id'])) {
                    DB::table('checkout_events')->where('user_id', $client->id)->where('main_section', 'nano')
                        ->where('checkout_id', $context['checkout_id'])->whereNull('order_id')->update(['order_id' => $order->id]);
                    unset($context['checkout_id']);
                }
                OrderAnalyticsContext::create(['order_id' => $order->id, 'schema_version' => 2] + $context);
            }
            $this->events->record('order_created', $order, ['service' => $key], 'created');
            $this->events->record('generate_lead', $order, ['service' => $key, 'event_id' => 'lead_'.$order->id]);

            return $order;
        });
    }

    public function change(int $id, int $actor, array $data): Order
    {
        return DB::transaction(function () use ($id, $actor, $data) {
            $order = Order::whereType('nano')->lockForUpdate()->findOrFail($id);
            $detail = $order->nanoDetail;
            $next = $data['status'];
            abort_if($next === 'confirmed' || ! in_array($next, self::NEXT[$order->status] ?? [], true), 409);
            $quote = $order->nanoQuote;
            abort_if($quote?->state === 'paying', 409, 'Payment in progress');
            if ($next === 'inspection_scheduled') {
                $detail->update(['inspection_at' => $data['inspection_at']]);
            }
            if ($next === 'canceled' || $next === 'awaiting_approval') {
                $quote?->update(['state' => 'withdrawn']);
            }
            if ($next === 'canceled') {
                $order->admin_cancel_reason = $data['reason'];
            }
            if ($next === 'awaiting_approval') {
                $services = $this->catalog->services($this->catalog->settings(), true, $order->city_id);
                $lines = $this->catalog->lines($services[$detail->service], $data['items'], true);
                $gross = round(array_sum(array_column($lines, 'total')), 2);
                abort_if($gross > 99999999, 422);
                OrderQuote::create([
                    'order_id' => $id, 'created_by' => $actor, 'lines' => $lines, 'gross' => $gross,
                    'execute_at' => $data['execute_date'].' '.$data['from'], 'execute_to' => $data['to'],
                    'note' => $data['note'] ?? null,
                ]);
            }
            if ($next === 'finished') {
                abort_unless($quote?->state === 'paid' && round($order->paid, 2) === round($order->total_price, 2), 409);
                app(OrdersService::class)->completeOrderFinancials($id);
            }
            $this->transition($order, $next, $actor);
            $order->unsetRelation('nanoQuote');

            return $order;
        });
    }

    public function transition(Order $order, string $status, int $actor): void
    {
        abort_unless(in_array($status, self::NEXT[$order->status] ?? [], true), 409);
        $order->status = $status;
        $order->order_status_times = [$status => now()->toDateTimeString()];
        $order->save();
        $detail = $order->nanoDetail;
        $history = $detail->history;
        $history[] = ['status' => $status, 'at' => now()->toIso8601String(), 'actor' => $actor];
        $detail->update(['history' => $history]);
        $this->events->record('nano_status_changed', $order, ['service' => $detail->service, 'status' => $status], (string) count($history));
        $english = $order->client?->default_language === 'en';
        $title = $english ? 'Nano order '.$order->reference_id : 'طلب النانو '.$order->reference_id;
        $body = $status === 'awaiting_approval'
            ? ($english ? 'Your quote is ready. Review the price and appointment.' : 'عرض السعر جاهز. راجع السعر والموعد واعتمد الطلب.')
            : ($english ? 'Your order status was updated.' : 'تم تحديث حالة طلبك.');
        Notification::create([
            'types' => json_encode(['apps']), 'for' => 'users', 'for_data' => json_encode([$order->client_id]),
            'title' => $title, 'body' => $body, 'order_id' => $order->id,
            'payload' => json_encode(['key' => 'order', 'key_id' => $order->id, 'type' => 'nano', 'status' => $status, 'title' => $title, 'body' => $body]),
        ]);
    }
}
