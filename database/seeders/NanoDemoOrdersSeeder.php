<?php

namespace Database\Seeders;

use Core\Orders\Services\NanoCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class NanoDemoOrdersSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $catalog = app(NanoCatalog::class);
            $config = $catalog->settings(true);
            $city = $config['cities'][0] ?? null;
            if (! $city) {
                throw new RuntimeException('Configure at least one Nano coverage city before seeding demo orders.');
            }

            $services = $catalog->services($config, false, $city);
            $now = now('Asia/Riyadh');
            $cases = [
                ['N-DEMO-01', 'furniture', 'inspection_scheduled', 'عميل تجريبي للأثاث', ['quantity' => 2]],
                ['N-DEMO-02', 'carpet', 'awaiting_approval', 'عميل تجريبي للسجاد', ['width' => 2, 'height' => 3]],
            ];

            foreach ($cases as [$reference, $service, $status, $client, $measurements]) {
                if (DB::table('orders')->where('reference_id', $reference)->exists()) {
                    continue;
                }

                $category = $services[$service] ?? null;
                $product = collect($category['products'] ?? [])->first(fn ($item) => $item['price'] > 0);
                if (! $product) {
                    throw new RuntimeException("An active priced Nano product is required for {$service}.");
                }

                $requestItem = ['product_id' => $product['id']] + $measurements;
                $lines = $catalog->lines($category, [$requestItem]);
                $inspection = $status === 'inspection_scheduled'
                    ? $now->copy()->addDay()->setTime(10, 0)
                    : $now->copy()->subHour();
                $execution = $now->copy()->addDays(3)->setTime(13, 0);

                // Insert fixtures without observers, marketing events, login details or payment requests.
                $timestamps = ['created_at' => now(), 'updated_at' => now()];
                $clientId = DB::table('users')->insertGetId([
                    'fullname' => $client,
                    'default_language' => 'ar',
                    'is_active' => false,
                    'is_allow_notify' => false,
                ] + $timestamps);

                $orderId = DB::table('orders')->insertGetId([
                    'type' => 'nano', 'reference_id' => $reference, 'client_id' => $clientId, 'city_id' => $city,
                    'status' => $status, 'order_status_times' => json_encode([$status => now()->toDateTimeString()], JSON_THROW_ON_ERROR),
                    'note' => 'طلب تجريبي لمراجعة الداشبورد. لا يُنفّذ.',
                    'order_price' => 0, 'delivery_price' => 0, 'total_price' => 0,
                    'paid' => 0, 'hide_payment_option' => true, 'is_admin_accepted' => false,
                ] + $timestamps);

                $history = [
                    ['status' => 'pending_contact', 'at' => $now->copy()->subHours(3)->toIso8601String()],
                    ['status' => 'inspection_scheduled', 'at' => $now->copy()->subHours(2)->toIso8601String()],
                ];
                if ($status === 'awaiting_approval') {
                    $history[] = ['status' => 'awaiting_pricing', 'at' => $inspection->toIso8601String()];
                    $history[] = ['status' => 'awaiting_approval', 'at' => $now->toIso8601String()];
                }
                DB::table('nano_order_details')->insert([
                    'order_id' => $orderId, 'client_id' => $clientId, 'service' => $service,
                    'request_key' => (string) Str::uuid(), 'inspection_at' => $inspection->toDateTimeString(),
                    'history' => json_encode($history, JSON_THROW_ON_ERROR),
                    'original' => json_encode([
                        'address' => ['id' => null, 'city_id' => $city, 'name' => 'عنوان تجريبي'],
                        'facades' => null, 'photos' => [], 'lines' => $lines,
                        'estimate' => array_sum(array_column($lines, 'total')),
                        'slot' => $inspection->toDateString().' 10:00-12:00',
                    ], JSON_THROW_ON_ERROR),
                ] + $timestamps);

                if ($status === 'awaiting_approval') {
                    $quoteLines = $catalog->lines($category, [$requestItem + ['unit_price' => $product['price']]], true);
                    DB::table('order_quotes')->insert([
                        'order_id' => $orderId, 'created_by' => $clientId,
                        'lines' => json_encode($quoteLines, JSON_THROW_ON_ERROR),
                        'gross' => array_sum(array_column($quoteLines, 'total')),
                        'execute_at' => $execution->toDateTimeString(), 'execute_to' => '16:00:00',
                        'note' => 'عرض تجريبي بعد معاينة سجادة بمقاس ٢ × ٣ م.',
                        'state' => 'open',
                    ] + $timestamps);
                }
            }
        });

        $this->command?->info('Nano demo orders available: N-DEMO-01 and N-DEMO-02.');
    }
}
