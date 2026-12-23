<?php

namespace Core\Orders\Controllers\Api\Client;

use App\Http\Controllers\Controller;
use Core\Orders\Models\CheckoutEvent;
use Core\Orders\Requests\Api\CheckoutEventRequest;
use Illuminate\Support\Facades\DB;

class CheckoutAnalyticsController extends Controller
{
    public function store(CheckoutEventRequest $request)
    {
        $data = $request->validated();
        $appVersion = $request->header('app_version');

        $inserted = DB::table('checkout_events')->insertOrIgnore([
            'event_id' => $data['event_id'],
            'checkout_id' => $data['checkout_id'],
            'user_id' => $request->user()->id,
            'event_name' => $data['event_name'],
            'order_mode' => $data['order_mode'] ?? null,
            'main_section' => $data['main_section'] ?? null,
            'platform' => $data['platform'] ?? null,
            'app_version' => is_string($appVersion) ? mb_substr($appVersion, 0, 100) : null,
            'city_id' => $data['city_id'] ?? null,
            'district_id' => $data['district_id'] ?? null,
            'coverage_status' => $data['coverage_status'] ?? null,
            'location_permission' => $data['location_permission'] ?? null,
            'cart_value' => $data['cart_value'] ?? null,
            'cart_item_count' => $data['cart_item_count'] ?? null,
            'block_reason' => $data['block_reason'] ?? null,
            'checkout_step' => $data['checkout_step'] ?? null,
            'payment_method' => $data['payment_method'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted === 0) {
            $existing = DB::table('checkout_events')
                ->where('event_id', $data['event_id'])
                ->first(['user_id', 'checkout_id', 'event_name']);

            if (!$existing
                || (int) $existing->user_id !== (int) $request->user()->id
                || $existing->checkout_id !== $data['checkout_id']
                || $existing->event_name !== $data['event_name']) {
                return response()->json([
                    'status' => 'fail',
                    'message' => 'event_id is already used for a different event',
                    'data' => null,
                ], 409);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => '',
            'data' => ['accepted' => true],
        ]);
    }
}
