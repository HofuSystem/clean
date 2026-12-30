<?php

namespace Core\Orders\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_id' => ['required', 'uuid'],
            'checkout_id' => ['required', 'uuid'],
            'event_name' => ['required', 'string', Rule::in([
                'view_item_list', 'view_item', 'add_to_cart', 'nano_details_view',
                'coupon_applied', 'push_prompt_shown', 'push_prompt_result', 'push_opened',
                'view_cart',
                'service_viewed',
                'cart_item_added',
                'begin_checkout',
                'checkout_step_viewed',
                'address_add_started',
                'address_saved',
                'coverage_checked',
                'slot_selected',
                'add_shipping_info',
                'add_payment_info',
                'checkout_blocked',
                'checkout_submit',
            ])],
            'order_mode' => ['nullable', 'string', 'max:40'],
            'main_section' => ['nullable', 'string', 'max:64'],
            'nano_service' => ['nullable','in:furniture,carpet,marble,thermal'],
            'product_id' => ['nullable','integer','min:1'],
            'quantity' => ['nullable','integer','min:1','max:999'],
            'prompt_result' => ['nullable','in:granted,denied,dismissed'],
            'app_instance_id' => ['nullable','string','max:255'],
            'platform' => ['nullable', Rule::in(['ios', 'android'])],
            'city_id' => ['nullable', 'integer', 'min:1'],
            'district_id' => ['nullable', 'integer', 'min:1'],
            'coverage_status' => ['nullable', Rule::in([
                'covered',
                'not_covered_yet',
                'temporarily_stopped',
            ])],
            'location_permission' => ['nullable', Rule::in([
                'granted',
                'denied',
                'restricted',
                'not_requested',
            ])],
            'cart_value' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'cart_item_count' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'block_reason' => ['nullable', Rule::in([
                'minimum_order_not_met',
                'outside_service_area',
                'coverage_paused',
                'location_permission_denied',
                'gps_disabled',
                'invalid_location',
                'address_not_found',
                'no_pickup_slot',
                'no_delivery_slot',
                'payment_issue',
                'unknown',
            ])],
            'checkout_step' => ['nullable', Rule::in(['cart', 'address', 'slot', 'payment', 'submit'])],
            'payment_method' => ['nullable', 'string', 'max:32'],
        ];
    }
}
