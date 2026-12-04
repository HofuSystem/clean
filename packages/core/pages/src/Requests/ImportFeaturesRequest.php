<?php

namespace Core\Pages\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Core\Settings\Traits\ApiResponse;

class ImportFeaturesRequest extends FormRequest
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
		 "data.*.translations.en.title"  =>  ['required','string','max:255'],
		 "data.*.translations.ar.title"  =>  ['required','string','max:255'],
		 "data.*.translations.en.description" => ['required','string','max:1000'],
		 "data.*.translations.ar.description" => ['required','string','max:1000'],
		 "data.*.translations.en.bullets_text" => ['nullable','string','max:3000'],
		 "data.*.translations.ar.bullets_text" => ['nullable','string','max:3000'],
		 "data.*.section"                =>  ['nullable','in:b2b,b2c,services'],
		 "data.*.is_active"              =>  ['nullable','boolean'],
		 "data.*.icon"                   =>  ['required','string','max:255'],
		 "data.*.sort_order"             =>  ['nullable','integer','min:0','max:1000000000'],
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
		 "data.*.translations.en.title.string"    =>  trans('title should be a string'),
		 "data.*.translations.en.title.required"  =>  trans('title is required'),
		 "data.*.translations.ar.title.string"    =>  trans('title should be a string'),
		 "data.*.translations.ar.title.required"  =>  trans('title is required'),
		 "data.*.section.in"                      =>  trans('section must be b2b, b2c or services'),
		 "data.*.is_active.boolean"               =>  trans('is active should be a boolean'),
		 "data.*.is_active.required"              =>  trans('is active is required'),
		];

    }

    protected function failedValidation(Validator $validator)
    {
      throw new HttpResponseException($this->returnValidationError($validator));
    }

}
