<?php

namespace Core\Pages\Requests;

use App\Support\WebsiteServicePages;
use Core\Pages\Models\Page;
use Core\Pages\Services\WebsitePageIntroduction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Core\Settings\Traits\ApiResponse;

class PagesRequest extends FormRequest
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
      $slug = $this->route('id') ? Page::whereKey($this->route('id'))->value('slug') : null;
      $editsBlogIntroduction = $this->has('blog_intro') && in_array($slug, Page::BLOG_INDEX_SLUGS, true);
      $introFields = WebsitePageIntroduction::fields((string) $slug);
      $pageTitle = [$editsBlogIntroduction || $introFields ? 'sometimes' : 'required', 'string'];
      $serviceTemplates = in_array($this->input('slug'), WebsiteServicePages::SLUGS, true)
          ? ',service-item,service-section,service-faq' : '';
      if ($this->input('slug') === 'services') $serviceTemplates = ',service-card';
      if ($this->input('slug') === 'gifts') $serviceTemplates = ',gift-occasion-item,gift-step-item,gift-faq-item,gift-benefit-item,gift-delivery-item,gift-slot-item,gift-collection-item,gifts-collection-bouquet,gifts-collection-vase';
      if ($this->input('slug') === 'home') $serviceTemplates = ',home-journey-item,home-why-item,home-app-item,home-order-item,home-stat-item,home-duration-stat,home-hero-stat,home-hero-fact,home-faq-item,home-mobile-cta';
      if (in_array($this->input('slug'), ['coverage', 'riyadh'], true)) $serviceTemplates = ',coverage-soon,coverage-soon-tab,coverage-not-found,coverage-bottom-copy,coverage-highlight-item';
      if ($this->input('slug') === 'b2b') $serviceTemplates = ',b2b-lms-copy,b2b-host-copy,b2b-host-demo-copy,b2b-demo-copy,b2b-contract-item,b2b-lms-feature-item,b2b-demo-metric,b2b-demo-batch,b2b-host-feature-item';
      if ($this->input('slug') === 'pricing') $serviceTemplates = ',pricing-policy-copy,pricing-slots-copy,pricing-slot-item,pricing-highlight-item,pricing-carpet-copy,pricing-extra-bag-copy';
      return [
			 "slug"                                    =>  ['required','string'],
			 "translations.en.title"                   =>  $pageTitle,
			 "translations.ar.title"                   =>  $pageTitle,
			 "page_introduction"                       =>  $introFields ? ['sometimes','array:ar,en'] : ['prohibited'],
			 "page_introduction.*"                     =>  $introFields ? ['array:'.implode(',', $introFields)] : ['prohibited'],
			 "page_introduction.*.title"               =>  ['sometimes','required','string','max:255'],
			 "page_introduction.*.small_title"         =>  ['nullable','string','max:255'],
			 "page_introduction.*.description"         =>  ['nullable','string','max:10000'],
			 "blog_intro"                              =>  $editsBlogIntroduction ? ['required','array:ar,en'] : ['prohibited'],
			 "blog_intro.ar.title"                     =>  ['required_with:blog_intro','string','max:255'],
			 "blog_intro.en.title"                     =>  ['required_with:blog_intro','string','max:255'],
			 "blog_intro.ar.subtitle"                  =>  ['nullable','string','max:255'],
			 "blog_intro.en.subtitle"                  =>  ['nullable','string','max:255'],
			 "translations.en.meta_title"              =>  ['nullable','string','max:500'],
			 "translations.ar.meta_title"              =>  ['nullable','string','max:500'],
			 "translations.en.meta_description"        =>  ['nullable','string','max:1000'],
			 "translations.ar.meta_description"        =>  ['nullable','string','max:1000'],
			 "translations.en.seo_image"               =>  ['nullable','string','max:500'],
			 "translations.ar.seo_image"               =>  ['nullable','string','max:500'],
			 "translations.en.social_share_title"      =>  ['nullable','string','max:500'],
			 "translations.ar.social_share_title"      =>  ['nullable','string','max:500'],
			 "translations.en.social_share_description"=>  ['nullable','string','max:1000'],
			 "translations.ar.social_share_description"=>  ['nullable','string','max:1000'],
			 "translations.en.social_share_image"      =>  ['nullable','string','max:500'],
			 "translations.ar.social_share_image"      =>  ['nullable','string','max:500'],
			 "is_active"                               =>  ['nullable','boolean'],
			 "website_page_settings"                  =>  ['sometimes','array'],
			 "website_page_settings.website_carpet_price_per_meter" => ['nullable','numeric','min:0','max:999999'],
			 "website_page_settings.website_carpet_duration_ar" => ['nullable','string','max:100'],
			 "website_page_settings.website_carpet_duration_en" => ['nullable','string','max:100'],
		 "website_page_settings.website_clothes_duration_ar" => ['nullable','string','max:100'],
		 "website_page_settings.website_clothes_duration_en" => ['nullable','string','max:100'],
			 "website_page_settings.website_pickup_window_ar" => ['nullable','string','max:100'],
			 "website_page_settings.website_pickup_window_en" => ['nullable','string','max:100'],
			 "website_page_settings.policy_ar"                => ['sometimes','required','string'],
			 "website_page_settings.policy_en"                => ['sometimes','required','string'],
			 "website_page_settings.terms_ar"                 => ['sometimes','required','string'],
			 "website_page_settings.terms_en"                 => ['sometimes','required','string'],
			 "website_page_settings.whatsapp"                 => ['nullable','string','max:50'],
			 "website_page_settings.email"                    => ['nullable','email','max:255'],
			 "website_page_settings.address"                  => ['nullable','string','max:500'],
			 "sections"                                =>  ['nullable','array'],
			 "sections.*.translations.en.title"        =>  ['required','string'],
			 "sections.*.translations.ar.title"        =>  ['required','string'],
			 "sections.*.translations.en.small_title"  =>  ['required_if:sections.*.template,home-stat-item,home-hero-stat,b2b-demo-metric,b2b-demo-batch','nullable','string'],
			 "sections.*.translations.ar.small_title"  =>  ['required_if:sections.*.template,home-stat-item,home-hero-stat,b2b-demo-metric,b2b-demo-batch','nullable','string'],
			 "sections.*.translations.en.description"  =>  ['required_if:sections.*.template,service-section,service-faq,service-card,gift-step-item,gift-faq-item,gift-benefit-item,gift-delivery-item,gift-collection-item,home-journey-item,home-why-item,home-app-item,home-order-item,home-faq-item,b2b-lms-feature-item,b2b-demo-metric,b2b-demo-batch,b2b-host-feature-item,pricing-highlight-item,coverage-highlight-item','nullable','string'],
			 "sections.*.translations.ar.description"  =>  ['required_if:sections.*.template,service-section,service-faq,service-card,gift-step-item,gift-faq-item,gift-benefit-item,gift-delivery-item,gift-collection-item,home-journey-item,home-why-item,home-app-item,home-order-item,home-faq-item,b2b-lms-feature-item,b2b-demo-metric,b2b-demo-batch,b2b-host-feature-item,pricing-highlight-item,coverage-highlight-item','nullable','string'],
			 "sections.*.translations.en.steps_text"   =>  ['nullable','string','max:1000'],
			 "sections.*.translations.ar.steps_text"   =>  ['nullable','string','max:1000'],
			 "sections.*.translations.en.link_text"    =>  ['required_if:sections.*.template,service-card','nullable','string','max:255'],
			 "sections.*.translations.ar.link_text"    =>  ['required_if:sections.*.template,service-card','nullable','string','max:255'],
			 "sections.*.link_url"                     =>  ['required_if:sections.*.template,service-card','nullable','string','max:500','regex:~^(?:/(?!/)|https://)[^\s]*$~i'],
			 "sections.*.icon_class"                   =>  ['nullable','in:fa-solid fa-shirt,fa-solid fa-wand-magic-sparkles,fa-solid fa-rug,fa-solid fa-couch,fa-solid fa-shoe-prints,fa-solid fa-building,fa-solid fa-gift,fa-solid fa-eye-slash,fa-solid fa-location-dot,fa-solid fa-pen,fa-solid fa-calendar-days,fa-solid fa-mobile-screen,fa-solid fa-check,fa-solid fa-house,fa-solid fa-wallet,fa-solid fa-user-plus,fa-solid fa-star,fa-solid fa-box,fa-solid fa-tag,fa-solid fa-file-invoice,fa-solid fa-percent,fa-solid fa-truck-fast,fa-solid fa-stopwatch,fa-solid fa-shield-halved'],
			 "sections.*.video"                        =>  ['nullable','string'],
			 "sections.*.template"                     =>  ['required','string','in:hero,order-modes,pricing,why-us,services,app-features,testimonials,faq,contact,blogs,b2b,coverage,gifts-hero,gifts-collections,gifts-benefits,gifts-occasions,gifts-steps,gifts-faq,gifts-cta' . $serviceTemplates],
			 "sections.*.images"                       =>  ['nullable','string','max:255'],
			 "sections.*.id"                           =>  ['nullable','integer'],
			 "sections_order"                          =>  ['nullable','array'],
			 "sections_order.*"                        =>  ['required','integer','distinct'],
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
			 "slug.string"                                      =>  trans('slug should be a string'),
			 "slug.required"                                    =>  trans('slug is required'),
			 "translations.en.title.string"                     =>  trans('title should be a string'),
			 "translations.en.title.required"                   =>  trans('title is required'),
			 "translations.ar.title.string"                     =>  trans('title should be a string'),
			 "translations.ar.title.required"                   =>  trans('title is required'),
			 "is_active.boolean"                                =>  trans('is active should be a boolean'),
			 "is_active.required"                               =>  trans('is active is required'),
			 "sections.array"                                   =>  trans('sections is not array'),
			 "sections.*.translations.en.title.string"          =>  trans('title should be a string'),
			 "sections.*.translations.en.title.required"        =>  trans('title is required'),
			 "sections.*.translations.ar.title.string"          =>  trans('title should be a string'),
			 "sections.*.translations.ar.title.required"        =>  trans('title is required'),
			 "sections.*.translations.en.small_title.string"    =>  trans('small title should be a string'),
			 "sections.*.translations.en.small_title.required"  =>  trans('small title is required'),
			 "sections.*.translations.ar.small_title.string"    =>  trans('small title should be a string'),
			 "sections.*.translations.ar.small_title.required"  =>  trans('small title is required'),
			 "sections.*.translations.en.description.string"    =>  trans('description should be a string'),
			 "sections.*.translations.en.description.required"  =>  trans('description is required'),
			 "sections.*.translations.ar.description.string"    =>  trans('description should be a string'),
			 "sections.*.translations.ar.description.required"  =>  trans('description is required'),
			 "sections.*.video.string"                          =>  trans('video should be a string'),
			 "sections.*.video.required"                        =>  trans('video is required'),
			 "sections.*.template.in"                           =>  trans('template is not allowed'),
			 "sections.*.template.required"                     =>  trans('template is required'),
			 "sections.*.page_id.exists"                        =>  trans('page is not Valid'),
			 "sections.*.page_id.required"                      =>  trans('page is required'),
			 "sections.required"                                =>  trans('sections is required'),
			];

    }

    protected function failedValidation(Validator $validator)
    {
      throw new HttpResponseException($this->returnValidationError($validator));
    }

}
