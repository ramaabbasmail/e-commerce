<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use App\Models\Coupon;

class UpdateCouponRequest extends FormRequest
{
    public function rules(): array
    {
        $couponId = $this->route('id');
        $coupon = Coupon::find($couponId);

        return [
            'code' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('coupons')->ignore($couponId),
            ],
            'start_date' => 'nullable|date|after_or_equal:today',
            'discount_type' => ['nullable', Rule::in(['percentage', 'amount'])],
            'discount_value' => [
                'nullable',
                'numeric',
                function ($attribute, $value, $fail) {
                    if (request('discount_type') === 'percentage' && ($value < 1 || $value > 100)) {
                        $fail(__('coupons.discount_percentage_invalid'));
                    } elseif (request('discount_type') === 'amount' && $value < 1) {
                        $fail(__('coupons.discount_fixed_invalid'));
                    }
                }
            ],

            'end_date' => [
                'nullable',
                'date',
                function ($attribute, $value, $fail) use ($coupon) {
                    $startDate = request('start_date', $coupon->start_date);
                    if ($value && $startDate && $value <= $startDate) {
                        $fail(__('coupons.end_date_invalid'));
                    }
                }
            ],
            'is_active' => 'nullable|boolean',
        ];
    }

    public function authorize(): bool
    {
        return true;
    }

    public function messages()
    {
        return [
            'code.unique' => __('coupons.code_unique'),
            'start_date.after_or_equal' => __('coupons.start_date_invalid'),
            'end_date.date' => __('coupons.end_date_required'),
            'discount_type.in' => __('coupons.discount_type_invalid'),
            'is_active.boolean' => __('coupons.is_active_invalid'),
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
