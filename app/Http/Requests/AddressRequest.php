<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class AddressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'country' => 'required|string|max:100',
            'city' => 'required|string|max:100',
            'street' => 'required|string|max:255',
            'postal_code' => 'nullable|string|max:20',
            'address_line' => 'nullable|string|max:255',
        ];
    }
    public function messages(): array
    {
        return [
            'country.required' => __('addresses.country_required'),
            'city.required' => __('addresses.city_required'),
            'street.required' => __('addresses.street_required'),

        ];
    }
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => 0,
            'message' => __('addresses.validation_failed'),
            'result' => ['errors' => $validator->errors()],
        ], 422));
    }
}
