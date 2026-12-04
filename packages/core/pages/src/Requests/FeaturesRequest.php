<?php

namespace Core\Pages\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Core\Settings\Traits\ApiResponse;

class FeaturesRequest extends FormRequest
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
		 "translations.en.title"  =>  ['required','string','max:255'],
		 "translations.ar.title"  =>  ['required','string','max:255'],
		 "translations.en.description" => ['required','string','max:1000'],
		 "translations.ar.description" => ['required','string','max:1000'],
		 "translations.en.bullets_text" => ['nullable','string','max:3000'],
		 "translations.ar.bullets_text" => ['nullable','string','max:3000'],
		 "section"                =>  ['nullable','in:b2b,b2c,services'],
		 "is_active"              =>  ['nullable','boolean'],
		 "sort_order"             =>  ['nullable','integer','min:0','max:1000000000'],
		 "image"                  =>  ['nullable','string'],
		 "icon"                   =>  ['required','string','max:255'],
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
		 "translations.en.title.string"    =>  trans('title should be a string'),
		 "translations.en.title.required"  =>  trans('title is required'),
		 "translations.ar.title.string"    =>  trans('title should be a string'),
		 "translations.ar.title.required"  =>  trans('title is required'),
		 "section.in"                      =>  trans('section must be b2b, b2c or services'),
		 "is_active.boolean"               =>  trans('is active should be a boolean'),
		 "is_active.required"              =>  trans('is active is required'),
		];

    }

    protected function failedValidation(Validator $validator)
    {
      throw new HttpResponseException($this->returnValidationError($validator));
    }

}
