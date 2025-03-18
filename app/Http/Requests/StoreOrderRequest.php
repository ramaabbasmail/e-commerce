<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address_id' => 'required|exists:user_addresses,id',
            'coupon_id' => 'nullable|exists:coupons,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_value_ids' => 'nullable|array', // ✅ Ensure product_value_ids is an array
            'items.*.product_value_ids.*' => 'exists:product_attribute_values,id', // ✅ Validate each value inside array
            'items.*.quantity' => 'required|integer|min:1',
        ];
    }

    public function messages()
    {
        return [
            'address_id.required' => __('orders.address_id_required'),
            'address_id.exists' => __('orders.address_id_invalid'),
            'coupon_id.exists' => __('orders.coupon_id_invalid'),
            'items.required' => __('orders.items_required'),
            'items.array' => __('orders.items_array'),
            'items.min' => __('orders.items_min'),
            'items.*.product_id.required' => __('orders.product_id_required'),
            'items.*.product_id.exists' => __('orders.product_id_invalid'),
            'items.*.product_value_ids.array' => __('orders.product_value_ids_array'), // ✅ New validation message
            'items.*.product_value_ids.*.exists' => __('orders.product_value_id_invalid'), // ✅ Validate each value
            'items.*.quantity.required' => __('orders.quantity_required'),
            'items.*.quantity.integer' => __('orders.quantity_integer'),
            'items.*.quantity.min' => __('orders.quantity_min'),
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => 0,
            'message' => __('orders.validation_failed'),
            'result' => ['errors' => $validator->errors()],
        ], 422));
    }
}
