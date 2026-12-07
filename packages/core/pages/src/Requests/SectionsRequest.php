<?php

namespace Core\Pages\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Core\Settings\Traits\ApiResponse;
use Core\Pages\Models\Page;
use Core\Pages\Models\Section;

class SectionsRequest extends FormRequest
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
         'gift_slots_payload' => ['nullable', 'string', 'max:100000'],
		 "translations.en.title"        =>  ['required','string'],
		 "translations.ar.title"        =>  ['required','string'],
		 "translations.en.small_title"  =>  ['required_if:template,home-stat-item,home-hero-stat,b2b-demo-metric,b2b-demo-batch','nullable','string'],
		 "translations.ar.small_title"  =>  ['required_if:template,home-stat-item,home-hero-stat,b2b-demo-metric,b2b-demo-batch','nullable','string'],
		 "translations.en.description"  =>  ['required_if:template,service-section,service-faq,service-card,gift-step-item,gift-faq-item,gift-benefit-item,gift-delivery-item,gift-collection-item,home-journey-item,home-why-item,home-app-item,home-order-item,home-faq-item,b2b-lms-feature-item,b2b-demo-metric,b2b-demo-batch,b2b-host-feature-item,pricing-highlight-item,coverage-highlight-item','nullable','string'],
		 "translations.ar.description"  =>  ['required_if:template,service-section,service-faq,service-card,gift-step-item,gift-faq-item,gift-benefit-item,gift-delivery-item,gift-collection-item,home-journey-item,home-why-item,home-app-item,home-order-item,home-faq-item,b2b-lms-feature-item,b2b-demo-metric,b2b-demo-batch,b2b-host-feature-item,pricing-highlight-item,coverage-highlight-item','nullable','string'],
		 "translations.en.steps_text"  =>  ['nullable','string','max:1000'],
		 "translations.ar.steps_text"  =>  ['nullable','string','max:1000'],
		 "translations.en.link_text"    =>  ['required_if:template,service-card','nullable','string','max:255'],
		 "translations.ar.link_text"    =>  ['required_if:template,service-card','nullable','string','max:255'],
		 "link_url"                     =>  ['required_if:template,service-card','nullable','string','max:500','regex:~^(?:/(?!/)|https://)[^\s]*$~i'],
		 "icon_class"                   =>  ['nullable','in:fa-solid fa-shirt,fa-solid fa-wand-magic-sparkles,fa-solid fa-rug,fa-solid fa-couch,fa-solid fa-shoe-prints,fa-solid fa-building,fa-solid fa-gift,fa-solid fa-eye-slash,fa-solid fa-location-dot,fa-solid fa-pen,fa-solid fa-calendar-days,fa-solid fa-mobile-screen,fa-solid fa-check,fa-solid fa-house,fa-solid fa-wallet,fa-solid fa-user-plus,fa-solid fa-star,fa-solid fa-box,fa-solid fa-tag,fa-solid fa-file-invoice,fa-solid fa-percent,fa-solid fa-truck-fast,fa-solid fa-stopwatch,fa-solid fa-shield-halved'],
		 "video"                        =>  ['nullable','string'],
		 "template"                     =>  ['nullable', 'string', function ($attribute, $value, $fail) {
             if (!in_array($value, ['service-item', 'service-section', 'service-faq', 'service-card', 'gift-occasion-item', 'gift-step-item', 'gift-faq-item', 'gift-benefit-item', 'gift-delivery-item', 'gift-slot-item', 'gift-collection-item', 'gifts-collection-bouquet', 'gifts-collection-vase', 'home-journey-item', 'home-why-item', 'home-app-item', 'home-order-item', 'home-stat-item', 'home-duration-stat', 'home-hero-stat', 'home-hero-fact', 'home-faq-item', 'home-mobile-cta', 'home-pricing-copy', 'home-closing-cta', 'coverage-soon', 'coverage-soon-tab', 'coverage-not-found', 'coverage-bottom-copy', 'coverage-highlight-item', 'b2b-lms-copy', 'b2b-host-copy', 'b2b-host-demo-copy', 'b2b-demo-copy', 'b2b-contract-item', 'b2b-lms-feature-item', 'b2b-demo-metric', 'b2b-demo-batch', 'b2b-host-feature-item', 'pricing-policy-copy', 'pricing-slots-copy', 'pricing-slot-item', 'pricing-highlight-item', 'pricing-carpet-copy', 'pricing-extra-bag-copy'], true)) return;
             $pageId = $this->input('page_id') ?: Section::whereKey($this->route('id'))->value('page_id');
             $slugs = match (true) {
                 str_starts_with($value, 'gift-') || str_starts_with($value, 'gifts-collection-') => ['gifts'],
                 str_starts_with($value, 'home-') => ['home'],
                 str_starts_with($value, 'coverage-') => ['coverage', 'riyadh'],
                 str_starts_with($value, 'b2b-') => ['b2b'],
                 str_starts_with($value, 'pricing-') => ['pricing'],
                 $value === 'service-card' => ['services'],
                 default => ['wash-and-iron', 'dry-cleaning', 'carpet-upholstery-cleaning', 'shoe-care'],
             };
             if (!$pageId || !Page::whereKey($pageId)->whereIn('slug', $slugs)->exists()) {
                 $fail(trans('Invalid section for this page'));
             }
         }],
		 "page_id"                      =>  ['nullable','exists:pages,id'],
		 "order"                        =>  ['nullable','integer'],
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
		 "translations.en.title.string"          =>  trans('title should be a string'),
		 "translations.en.title.required"        =>  trans('title is required'),
		 "translations.ar.title.string"          =>  trans('title should be a string'),
		 "translations.ar.title.required"        =>  trans('title is required'),
		 "translations.en.small_title.string"    =>  trans('small title should be a string'),
		 "translations.en.small_title.required"  =>  trans('small title is required'),
		 "translations.ar.small_title.string"    =>  trans('small title should be a string'),
		 "translations.ar.small_title.required"  =>  trans('small title is required'),
		 "translations.en.description.string"    =>  trans('description should be a string'),
		 "translations.en.description.required"  =>  trans('description is required'),
		 "translations.ar.description.string"    =>  trans('description should be a string'),
		 "translations.ar.description.required"  =>  trans('description is required'),
		 "video.string"                          =>  trans('video should be a string'),
		 "video.required"                        =>  trans('video is required'),
		 "template.in"                           =>  trans('template is not allowed'),
		 "template.required"                     =>  trans('template is required'),
		 "page_id.exists"                        =>  trans('page is not Valid'),
		 "page_id.required"                      =>  trans('page is required'),
		 "order.integer"                         =>  trans('order should be an integer'),
		];

    }

    protected function failedValidation(Validator $validator)
    {
      throw new HttpResponseException($this->returnValidationError($validator));
    }

}
