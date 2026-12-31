<?php

namespace Core\Settings\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Core\Settings\Traits\ApiResponse;

class SettingsRequest extends FormRequest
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

	/**
	 * Get the validation rules that apply to the request.
	 *
	 * @return array
	 */
	public function rules()
	{
		return [
            ...\Core\Orders\Services\NanoCatalog::generalRules(),
			"name_en" => ['required', 'string'],
			"name_ar" => ['required', 'string'],
			"email" => ['nullable', 'email'],
			"phone" => ['nullable', 'string'],
			"whatsapp" => ['nullable', 'string'],
			"website_header_label_ar" => ['nullable', 'string', 'max:100'],
			"website_clothes_duration_ar" => ['nullable', 'string', 'max:100'],
			"website_clothes_duration_en" => ['nullable', 'string', 'max:100'],
			"website_carpet_price_per_meter" => ['nullable', 'numeric', 'min:0', 'max:999999'],
			"website_carpet_duration_ar" => ['nullable', 'string', 'max:100'],
			"website_carpet_duration_en" => ['nullable', 'string', 'max:100'],
			"website_pickup_window_ar" => ['nullable', 'string', 'max:100'],
			"website_pickup_window_en" => ['nullable', 'string', 'max:100'],
			"website_header_label_en" => ['nullable', 'string', 'max:100'],
			"website_header_message_ar" => ['nullable', 'string', 'max:500'],
			"website_header_message_en" => ['nullable', 'string', 'max:500'],
			"website_copyright_ar" => ['nullable', 'string', 'max:255'],
			"website_copyright_en" => ['nullable', 'string', 'max:255'],
			"website_footer_quick_title_ar" => ['nullable', 'string', 'max:100'],
			"website_footer_quick_title_en" => ['nullable', 'string', 'max:100'],
			"website_footer_support_title_ar" => ['nullable', 'string', 'max:100'],
			"website_footer_support_title_en" => ['nullable', 'string', 'max:100'],
			"website_footer_links_present" => ['nullable', 'boolean'],
			"website_footer_links" => ['nullable', 'array', 'max:30'],
			"website_footer_links.*.group" => ['required', 'in:quick,support'],
			"website_footer_links.*.label_ar" => ['required', 'string', 'max:100'],
			"website_footer_links.*.label_en" => ['required', 'string', 'max:100'],
			"website_footer_links.*.url" => ['required', 'string', 'max:500', 'regex:~^(?:whatsapp|/(?!/)[^\s]*|https://[^\s]+)$~i'],
			"address" => ['nullable', 'string'],
			"maps" => ['nullable', 'string'],
			"policy_en" => ['required', 'string'],
			"policy_ar" => ['required', 'string'],
			"terms_en" => ['required', 'string'],
			"terms_ar" => ['required', 'string'],
			"desc_en" => ['required', 'string'],
			"desc_ar" => ['required', 'string'],
			"about_ar" => ['required', 'string'],
			"about_en" => ['required', 'string'],
			"logo" => ['nullable', 'string'],
			"facebook" => ['nullable', 'string'],
			"twitter" => ['nullable', 'string'],
			"youtube" => ['nullable', 'string'],
			"instagram" => ['nullable', 'string'],
			"snapchat" => ['nullable', 'string'],
			"tiktok" => ['nullable', 'string'],
			"g_play_app" => ['nullable', 'string'],
			"app_store_app" => ['nullable', 'string'],
			"carpets_hours" => ['required', 'numeric'],
			"clothes_hours" => ['required', 'numeric'],
			"furniture_hours" => ['required', 'numeric'],
			"max_carpet_area" => ['required', 'numeric', 'min:0'],
			"delivery_charge" => ['required', 'numeric'],
			"free_delivery" => ['required', 'numeric'],
			"points_per_spent_riyal" => ['required', 'numeric'],
			"riyal_per_point_redeem" => ['required', 'numeric'],
			"minium_points_to_use" => ['required', 'numeric'],
			"register_points" => ['required', 'numeric'],
			"referral_image_en" => ['nullable', 'string'],
			"referral_image_ar" => ['nullable', 'string'],
			"referral_points" => ['required', 'numeric'],
			"referral_riyals" => ['required', 'numeric'],
			"notify_login_using" => ['required', 'array'],
			"notify_client_using" => ['required', 'array'],
			"notify_representatives_using" => ['required', 'array'],
			"login_using" => ['required', 'string'],
			"not_available_message_en" => ['required', 'string'],
			"not_available_message_ar" => ['required', 'string'],
			"testing_accounts" => ['nullable', 'array'],
			"testing_accounts.*" => ['required', 'exists:users,id'],
			"welcome_notification_title" => ['nullable', 'string'],
			"welcome_notification_body" => ['nullable', 'string'],
			"abandoned_cart_notification_title" => ['nullable', 'string'],
			"abandoned_cart_notification_body" => ['nullable', 'string'],
			"inactive_new_users_notification_title" => ['nullable', 'string'],
			"inactive_new_users_notification_body" => ['nullable', 'string'],
			"inactive_after_order_notification_title" => ['nullable', 'string'],
			"inactive_after_order_notification_body" => ['nullable', 'string'],
			"feedback_after_completion_notification_title" => ['nullable', 'string'],
			"feedback_after_completion_notification_body" => ['nullable', 'string'],
			"celebrate_birthday_notification_title" => ['nullable', 'string'],
			"celebrate_birthday_notification_body" => ['nullable', 'string'],
			"week_prices" => ['nullable', 'array'],
			"week_prices.*.day" => ['required', 'string', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
			"week_prices.*.percentage" => ['required', 'numeric'],
			"no_order_notifications" => ['nullable', 'array'],
			"no_order_notifications.*.days" => ['required', 'numeric'],
			"no_order_notifications.*.notification_title" => ['required', 'string'],
			"no_order_notifications.*.notification_body" => ['required', 'string'],
			"no_order_notifications.*.is_active" => ['required', 'boolean'],
			"no_order_notifications.*.added_points" => ['required', 'numeric'],
			"no_order_notifications.*.money_expiry_days" => ['required', 'numeric'],
			"no_order_notifications.*.notes" => ['nullable', 'string'],
			"order_min_price" => ['required', 'numeric'],
			"first_order_min_price" => ['required', 'numeric'],
			"allowed_payment_methods" => ['required', 'array'],
			"allowed_payment_methods.*" => ['required', 'string', 'in:cash,card,points,wallet'],
			"clothes_allowed_payment_methods" => ['required', 'array'],
			"clothes_allowed_payment_methods.*" => ['required', 'string', 'in:cash,card,points,wallet'],
			"maid_allowed_payment_methods" => ['required', 'array'],
			"maid_allowed_payment_methods.*" => ['required', 'string', 'in:cash,card,points,wallet'],
			"services_allowed_payment_methods" => ['required', 'array'],
			"services_allowed_payment_methods.*" => ['required', 'string', 'in:cash,card,points,wallet'],
			"sales_allowed_payment_methods" => ['required', 'array'],
			"sales_allowed_payment_methods.*" => ['required', 'string', 'in:cash,card,points,wallet'],
			"coverage_paused_title_ar" => ['nullable', 'string'],
			"coverage_paused_title_en" => ['nullable', 'string'],
			"coverage_paused_message_ar" => ['nullable', 'string'],
			"coverage_paused_message_en" => ['nullable', 'string'],
			"coverage_paused_button_ar" => ['nullable', 'string'],
			"coverage_paused_button_en" => ['nullable', 'string'],
			"coverage_not_reached_title_ar" => ['nullable', 'string'],
			"coverage_not_reached_title_en" => ['nullable', 'string'],
			"coverage_not_reached_message_ar" => ['nullable', 'string'],
			"coverage_not_reached_message_en" => ['nullable', 'string'],
			"coverage_not_reached_button_ar" => ['nullable', 'string'],
			"coverage_not_reached_button_en" => ['nullable', 'string'],
			"multiple_payment_fees" => ['nullable', 'numeric', 'min:0'],
			"tax_name_ar" => ['nullable', 'string'],
			"tax_name_en" => ['nullable', 'string'],
			"tax_commercial_registration" => ['nullable', 'string'],
			"tax_tax_number" => ['nullable', 'string'],
			"tax_street_name" => ['nullable', 'string'],
			"tax_building_no" => ['nullable', 'string'],
			"tax_district" => ['nullable', 'string'],
			"tax_postal_code" => ['nullable', 'string'],
			"tax_additional_number" => ['nullable', 'string'],
			"tax_city" => ['nullable', 'string'],
			"maid_scheduled" => ['nullable', 'array'],
			"maid_scheduled.*.from" => ['required', 'string'],
			"maid_scheduled.*.to" => ['required', 'string'],
			"clothes_tab" => ['nullable', 'in:0,1'],
			"maid_tab" => ['nullable', 'in:0,1'],
			"flowers_tab" => ['nullable', 'in:0,1'],
			"service_tab" => ['nullable', 'in:0,1'],
			"sales_tab" => ['nullable', 'in:0,1'],
			"follow_up_hours_diff" => ['nullable', 'integer', 'min:1'],
			"app_force_update" => ['nullable', 'in:0,1'],
			"app_update_message" => ['nullable', 'string'],
			"app_update_message_ar" => ['nullable', 'string'],
			"app_update_message_en" => ['nullable', 'string'],
			"android_latest_version" => ['nullable', 'string', 'max:50'],
			"android_min_supported_version" => ['nullable', 'string', 'max:50'],
			"ios_latest_version" => ['nullable', 'string', 'max:50'],
			"ios_min_supported_version" => ['nullable', 'string', 'max:50'],
		];

	}

	/**
	 * Get the error messages for the defined validation rules.
	 *
	 * @return array
	 */
	public function messages()
	{
		return [
			"translations.en.text.string" => trans('name should be a string'),
			"translations.en.text.required" => trans('name is required'),
			"translations.ar.text.string" => trans('name should be a string'),
			"translations.ar.text.required" => trans('name is required'),
			"email.email" => trans('email should be a email'),
			"email.required" => trans('email is required'),
			"phone.string" => trans('phone should be a string'),
			"phone.required" => trans('phone is required'),
			"whatsapp.string" => trans('whatsapp should be a string'),
			"whatsapp.required" => trans('whatsapp is required'),
			"translations.en.policy.string" => trans('policy should be a string'),
			"translations.en.policy.required" => trans('policy is required'),
			"translations.ar.policy.string" => trans('policy should be a string'),
			"translations.ar.policy.required" => trans('policy is required'),
			"translations.en.terms.string" => trans('terms  should be a string'),
			"translations.en.terms.required" => trans('terms  is required'),
			"translations.ar.terms.string" => trans('terms  should be a string'),
			"translations.ar.terms.required" => trans('terms  is required'),
			"translations.en.description.string" => trans('description should be a string'),
			"translations.en.description.required" => trans('description is required'),
			"translations.ar.description.string" => trans('description should be a string'),
			"translations.ar.description.required" => trans('description is required'),
			"translations.en.about_us.string" => trans('about us should be a string'),
			"translations.en.about_us.required" => trans('about us is required'),
			"translations.ar.about_us.string" => trans('about us should be a string'),
			"translations.ar.about_us.required" => trans('about us is required'),
			"facebook.string" => trans('Facebook should be a string'),
			"facebook.required" => trans('Facebook is required'),
			"twitter.string" => trans('Twitter should be a string'),
			"twitter.required" => trans('Twitter is required'),
			"youtube.string" => trans('Youtube should be a string'),
			"youtube.required" => trans('Youtube is required'),
			"instagram.string" => trans('Instagram should be a string'),
			"instagram.required" => trans('Instagram is required'),
			"android_link.string" => trans('android link should be a string'),
			"android_link.required" => trans('android link is required'),
			"ios_link.string" => trans('ios link should be a string'),
			"ios_link.required" => trans('ios link is required'),
		];

	}

	protected function failedValidation(Validator $validator)
	{
		throw new HttpResponseException($this->returnValidationError($validator));
	}

}
