<?php

namespace Core\Orders\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Core\Orders\Models\CheckoutEvent;
use Core\Settings\Traits\ApiResponse;
use Illuminate\Support\Str;

class CreateOrderRequest extends FormRequest
{
  use ApiResponse;

  /**
   * Determine if the user is authorized to make this request.
   *
   * @return bool
   */
  public function authorize()
  {
    return true;
  }

  protected function prepareForValidation()
  {
    $booleans = ['perfume', 'request_address', 'hide_identity', 'wallet_used', 'points_used', 'is_delivery_free'];
    $merge = [];
    foreach ($booleans as $key) {
      if ($this->has($key) && !is_null($this->input($key))) {
        $val = $this->input($key);
        if (is_string($val)) {
          if (in_array(strtolower($val), ['true', '1'], true)) {
            $merge[$key] = true;
          } elseif (in_array(strtolower($val), ['false', '0'], true)) {
            $merge[$key] = false;
          }
        }
      }
    }

    // Branch SDK payloads can serialize this boolean as "true"/"false".
    // Normalize those values before Laravel's boolean validation so optional
    // attribution metadata does not reject an otherwise valid order.
    $analyticsContext = $this->input('analytics_context');
    if (is_array($analyticsContext)) {
      foreach (['branch_first', 'branch_latest'] as $branchKey) {
        $clickedBranchLink = $analyticsContext[$branchKey]['clicked_branch_link'] ?? null;
        if (is_string($clickedBranchLink)) {
          $normalized = strtolower($clickedBranchLink);
          if (in_array($normalized, ['true', '1'], true)) {
            $analyticsContext[$branchKey]['clicked_branch_link'] = true;
          } elseif (in_array($normalized, ['false', '0'], true)) {
            $analyticsContext[$branchKey]['clicked_branch_link'] = false;
          }
        }
      }
    }
    if ($this->exists('analytics_context')) {
      $analyticsRules = array_filter($this->rules(), static fn (string $key): bool => str_starts_with($key, 'analytics_context'), ARRAY_FILTER_USE_KEY);
      // Attribution is optional: discard invalid metadata without rejecting an order.
      $merge['analytics_context'] = validator(['analytics_context' => $analyticsContext], $analyticsRules)->fails()
        ? null : $analyticsContext;
    }

    if ($this->has('starch_level')) {
      $starch = is_string($this->input('starch_level')) ? trim($this->input('starch_level')) : $this->input('starch_level');
      if (empty($starch) || $starch === 'null') {
        $merge['starch_level'] = 'none';
      }
    } else {
      $merge['starch_level'] = 'none';
    }

    if ($this->input('type') === 'fastorder') {
      if ($this->filled('service_type')) {
        $serviceType = $this->input('service_type');
        $serviceTypeMap = [
          'iron_only'     => 'كوي فقط',
          'wash_only'     => 'غسيل فقط',
          'wash_iron'     => 'غسيل وكوي',
          'wash_and_iron' => 'غسيل وكوي',
          'dry_clean'     => 'تنظيف جاف',
        ];
        $serviceTypeLabel = trim((string) ($serviceTypeMap[$serviceType] ?? $serviceType));
        $customerNote = trim((string) $this->input('desc', ''));
        $merge['desc'] = $customerNote !== '' && $customerNote !== $serviceTypeLabel && $customerNote !== $serviceType
          ? $serviceTypeLabel . ' - ' . $customerNote
          : $serviceTypeLabel;
      }
    } elseif ($this->input('type') === 'clothes') {
      $serviceTypeValues = ['iron_only', 'wash_only', 'wash_iron', 'wash_and_iron', 'dry_clean', 'كوي فقط', 'غسيل فقط', 'غسيل وكوي', 'تنظيف جاف'];
      if ($this->has('desc') && in_array(trim((string)$this->input('desc')), $serviceTypeValues, true)) {
        $merge['desc'] = null;
      }
    }

    if (!empty($merge)) {
      $this->merge($merge);
    }
  }

  /**
   * Get the validation rules that apply to the request.
   *
   * @return array
   */
  public function rules()
  {
    $data = [
      'type'                          => 'required|in:clothes,fastorder,sales,services,host,care,selfcare,maidflex,maidscheduled,maidPackage,maidoffer',
      'service_type'                  => 'nullable|string',
      'desc'                          => 'nullable|string',
      'receiving_day'                 => 'nullable|string',
      'receiving_date'                => 'nullable|date|date_format:Y-m-d|after_or_equal:' . now()->format('Y-m-d'),
      'receiving_time'                => 'nullable|date_format:H:i',
      'receiving_to_time'             => 'nullable|date_format:H:i',
      'delivery_day'                  => 'nullable',
      'delivery_date'                 => 'nullable|date|date_format:Y-m-d|after_or_equal:' . now()->format('Y-m-d'),
      'delivery_time'                 => 'nullable|date_format:H:i',
      'delivery_to_time'              => 'nullable|date_format:H:i',

      'service_days_per_week'         => 'nullable|string',
      'service_days_per_month'        => 'nullable|string',
      'execute_day'                   => 'nullable|string',
      'execute_date'                  => 'nullable|date|date_format:Y-m-d|after_or_equal:' . now()->format('Y-m-d'),
      'execute_time'                  => 'nullable|date_format:H:i',
      'execute_to_time'               => 'nullable|date_format:H:i',

      'receiving_lat'                 => 'nullable|string',
      'receiving_lng'                 => 'nullable|string',
      'receiving_location'            => 'nullable|string',

      'delivery_lat'                  => 'nullable|string',
      'delivery_lng'                  => 'nullable|string',
      'delivery_location'             => 'nullable|string',

      'delivery_address_id'          => 'nullable|exists:addresses,id',
      'receiving_address_id'         => 'nullable|exists:addresses,id',
      'execute_address_id'           => 'nullable|exists:addresses,id',

      'coupon_id'                     => 'nullable|exists:coupons,id',
      'total_coupon'                  => 'nullable|required_with:coupon_id',
      'has_coupon'                    => 'nullable',
      'delivery_price'                => 'nullable|numeric|min:0',
      'pay_type'                      => 'required|in:card,cash,wallet',
      'transaction_id'                => 'nullable|string|max:255',

      'status'                        => 'nullable|in:pending,pending_payment',

      'order_price'                   => 'required',
      'total_price'                   => 'required',
      'paid'                          => 'nullable',
      'total_cost'                    => 'nullable',

      'wallet_used'                   => 'required',
      'wallet_balance'                => 'required',
      'total_after_wallet'            => 'required',
      'wallet_amount_used'            => 'nullable',
      
      'points_used'                   => 'nullable',
      'points_amount_used'            => 'nullable',
      'points_amount'                 => 'nullable',

      'products'                      => 'nullable|required_if:type,clothes,sales,services',
      'products.*.id'                 => 'nullable|required_if:type,clothes,sales,services|exists:products,id',
      'products.*.variant_id'         => 'nullable|integer|exists:product_variants,id',
      'products.*.extra_pieces_count' => 'nullable|integer|min:0|max:1000',
      'products.*.quantity'           => 'nullable|required_if:type,clothes,sales,services',
      'products.*.width'              => 'nullable|required_if:products.product_type,carpet',
      'products.*.height'             => 'nullable|required_if:products.product_type,carpet',
      'products.*.customizations'                  => 'nullable|array',
      'products.*.customizations.*.setting_id'     => 'nullable|exists:product_settings,id',
      'products.*.customizations.*.options_id'     => 'nullable|exists:product_settings,id',
      'products.*.card_note'                       => 'nullable|string',

      'order_for'                     => 'nullable|string|in:me,other',
      'recipient_name'                => 'nullable|required_if:order_for,other|string|max:255',
      'recipient_phone'               => 'nullable|required_if:order_for,other|string|max:255',
      'request_address'               => 'nullable|boolean',
      'hide_identity'                 => 'nullable|boolean',
      'perfume'                       => 'nullable|boolean',
      'starch_level'                  => 'nullable|string|in:none,light,medium,heavy',

      'service_id'                    => 'nullable',
      'nationality_id'                => 'nullable|exists:category_settings,id',
      'contract_duration_id'          => 'nullable|exists:category_settings,id',
      'service_type_id'               => 'nullable|exists:category_types,id',
      'uniform_id'                    => 'nullable|exists:category_settings,id',
      'worker_count_id'               => 'nullable|exists:category_settings,id',
      'hours_count_id'                => 'nullable|exists:category_settings,id',
      'period_id'                     => 'nullable|exists:category_settings,id',
      'duration_id'                   => 'nullable|exists:category_settings,id',
      'additional_id'                 => 'nullable|exists:category_settings,id',
      'days_per_week'                 => 'nullable',
      'days_per_week_names'           => 'nullable',
      'days_per_month_dates'          => 'nullable',
      'online_payment_method'         => 'nullable',
      'city_id'                       => 'nullable|numeric|exists:cities,id',
      'district_id'                   => 'nullable|numeric|exists:districts,id',

      // Optional V2 attribution context. Older app versions do not send this object.
      'analytics_context'                         => 'nullable|array:app_instance_id,app_version,session_id,platform,checkout_id,branch_first,branch_latest',
      'analytics_context.app_instance_id'         => 'nullable|string|max:255',
      'analytics_context.app_version'             => 'nullable|string|max:100',
      'analytics_context.session_id'               => 'nullable|integer|min:0',
      'analytics_context.platform'                 => 'nullable|string|in:ios,android',
      'analytics_context.checkout_id'              => 'nullable|uuid',
      'analytics_context.branch_first'             => 'nullable|array:channel,feature,campaign,click_id,clicked_branch_link,click_timestamp',
      'analytics_context.branch_first.channel'     => 'nullable|string|max:255',
      'analytics_context.branch_first.feature'     => 'nullable|string|max:255',
      'analytics_context.branch_first.campaign'    => 'nullable|string|max:255',
      'analytics_context.branch_first.click_id'    => 'nullable|string|max:255',
      'analytics_context.branch_first.clicked_branch_link' => 'nullable|boolean',
      'analytics_context.branch_first.click_timestamp' => 'nullable|integer|min:0',
      'analytics_context.branch_latest'            => 'nullable|array:channel,feature,campaign,click_id,clicked_branch_link,click_timestamp',
      'analytics_context.branch_latest.channel'    => 'nullable|string|max:255',
      'analytics_context.branch_latest.feature'    => 'nullable|string|max:255',
      'analytics_context.branch_latest.campaign'   => 'nullable|string|max:255',
      'analytics_context.branch_latest.click_id'   => 'nullable|string|max:255',
      'analytics_context.branch_latest.clicked_branch_link' => 'nullable|boolean',
      'analytics_context.branch_latest.click_timestamp' => 'nullable|integer|min:0',
    ];
    if($this->pay_type == 'card' && $this->status != 'pending_payment'){
      $data['transaction_id'] .= '|required';
    }
    return $data;
  }



  protected function failedValidation(Validator $validator)
  {
    $context = $this->input('analytics_context', []);
    $checkoutId = is_array($context) ? ($context['checkout_id'] ?? null) : null;
    if (is_string($checkoutId) && Str::isUuid($checkoutId) && $this->user()) {
      try {
        CheckoutEvent::create([
          'event_id' => (string) Str::uuid(),
          'checkout_id' => $checkoutId,
          'user_id' => $this->user()->id,
          'event_name' => 'order_create_failed',
          'checkout_step' => 'submit',
          'failure_code' => 'request_validation',
          'http_status' => 422,
        ]);
      } catch (\Throwable $exception) {
        // Telemetry must not replace the existing validation response.
      }
    }

    throw new HttpResponseException($this->returnErrorMessage($validator->errors()->first(),$validator->errors(),['status'=>'fail'],422));
  }
}
