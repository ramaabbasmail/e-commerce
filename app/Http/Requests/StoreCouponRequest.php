<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreCouponRequest extends FormRequest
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
            'code' => 'required|string|max:255|unique:coupons,code',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
            'discount_type' => ['required', Rule::in(['percentage', 'amount'])],
            'discount_value' => [
                'required',
                'numeric',
                function ($attribute, $value, $fail) {
                    if (request('discount_type') === 'percentage' && ($value < 1 || $value > 100)) {
                        $fail(__('coupons.discount_percentage_invalid'));
                    } elseif (request('discount_type') === 'amount' && $value < 1) {
                        $fail(__('coupons.discount_fixed_invalid'));
                    }
                }
            ],

        ];
    }
    public function messages()
    {
        return [
            'code.required' => __('coupons.code_required'),
            'code.unique' => __('coupons.code_unique'),
            'start_date.required' => __('coupons.start_date_required'),
            'start_date.after_or_equal' => __('coupons.start_date_invalid'),
            'end_date.required' => __('coupons.end_date_required'),
            'end_date.after' => __('coupons.end_date_invalid'),
            'discount_type.required' => __('coupons.discount_type_required'),
            'discount_type.in' => __('coupons.discount_type_invalid'),

            'discount_value.required' => __('coupons.discount_value_required'),
            'discount_value.numeric' => __('coupons.discount_value_numeric'),
        ];
    }
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => 0,
            'message' => __('coupons.validation_failed'),
            'result' => ['errors' => $validator->errors()],
        ], 422));
    }
}