<?php

namespace Core\Orders\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Prunable;

class CheckoutEvent extends Model
{
    use Prunable;

    protected $table = 'checkout_events';

    protected $fillable = [
        'event_id',
        'checkout_id',
        'user_id',
        'order_id',
        'event_name',
        'order_mode',
        'main_section',
        'platform',
        'app_version',
        'city_id',
        'district_id',
        'coverage_status',
        'location_permission',
        'cart_value',
        'cart_item_count',
        'block_reason',
        'checkout_step',
        'payment_method',
        'failure_code',
        'http_status',
    ];

    protected $casts = [
        'cart_value' => 'decimal:2',
        'cart_item_count' => 'integer',
        'http_status' => 'integer',
    ];

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(90));
    }
}
