<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class ProductRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'price_after_dicount' => 'nullable|numeric|min:0',
            'quantity' => 'required|integer|min:1',
            'delivery_time_min' => 'required|integer|min:0',
            'delivery_time_max' => 'required|integer|gte:delivery_time_min',
            'delivery_time_unit' => 'required|string|in:days,months,weeks',

            // Product Images (Required & Multiple)
            'images' => 'required|array|min:1',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp',

            // Attributes (Optional)
            'attributes' => 'nullable|array',
            'attributes.*.name_en' => 'nullable|string|max:255',
            'attributes.*.name_nl' => 'nullable|string|max:255',

            // Attribute Text Values (Required if present)
            'attributes.*.value' => 'sometimes|required|array|min:1',
            'attributes.*.value.*' => 'string|max:255',

            // Add these lines in your `rules()` method
            'attributes.*.nl_value' => 'sometimes|array|min:1',
            'attributes.*.nl_value.*' => 'nullable|string|max:255',

            // Attribute Images (Optional & Multiple)
            'attributes.*.image' => 'sometimes|array',
            'attributes.*.image.*' => 'image|mimes:jpeg,png,jpg,gif,webp',

            'attributes.*.price' => 'sometimes|array',
            'attributes.*.price.*' => 'nullable|numeric|min:0',

        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Custom error messages.
     */
    public function messages()
    {
        return [
            'category_id.required' => __('luxury_market.category_id_required'),
            'category_id.exists' => __('luxury_market.category_id_invalid'),
            'title.required' => __('luxury_market.title_required'),
            'title.max' => __('luxury_market.title_max'),
            'price.required' => __('luxury_market.price_required'),
            'price.numeric' => __('luxury_market.price_numeric'),
            'price.min' => __('luxury_market.price_min'),
            'quantity.required' => __('luxury_market.quantity_required'),
            'quantity.integer' => __('luxury_market.quantity_integer'),
            'quantity.min' => __('luxury_market.quantity_min'),

            'delivery_time_min.required' => __('luxury_market.delivery_time_min_required'),
            'delivery_time_max.required' => __('luxury_market.delivery_time_max_required'),
            'delivery_time_unit.required' => __('luxury_market.delivery_time_unit_required'),

            'delivery_time_min.integer' => __('luxury_market.delivery_time_min_integer'),
            'delivery_time_min.min' => __('luxury_market.delivery_time_min_min'),
            'delivery_time_max.integer' => __('luxury_market.delivery_time_max_integer'),
            'delivery_time_max.gte' => __('luxury_market.delivery_time_max_gte'),
            'delivery_time_unit.in' => __('luxury_market.delivery_time_unit_in'),

            // Product Images
            'images.required' => __('luxury_market.images_required'),
            'images.array' => __('luxury_market.images_array'),
            'images.min' => __('luxury_market.images_min'),
            'images.*.image' => __('luxury_market.image_invalid'),
            'images.*.mimes' => __('luxury_market.image_format'),

            // Attributes
            'attributes.array' => __('luxury_market.attributes_array'),
            'attributes.*.name_en.string' => __('luxury_market.attribute_name_string'),
            'attributes.*.name_en.max' => __('luxury_market.attribute_name_max'),
            'attributes.*.name_nl.string' => __('luxury_market.attribute_name_string'),
            'attributes.*.name_nl.max' => __('luxury_market.attribute_name_max'),

            // Attribute Text Values

            'attributes.*.value.array' => __('luxury_market.attribute_value_array'),
            'attributes.*.value.min' => __('luxury_market.attribute_value_min'),
            'attributes.*.value.*.string' => __('luxury_market.attribute_value_string'),
            'attributes.*.value.*.max' => __('luxury_market.attribute_value_max'),


            'attributes.*.nl_value.array' => __('luxury_market.attribute_value_array'),
            'attributes.*.nl_value.min' => __('luxury_market.attribute_value_min'),
            'attributes.*.nl_value.*.string' => __('luxury_market.attribute_value_string'),
            'attributes.*.nl_value.*.max' => __('luxury_market.attribute_value_max'),

            // Attribute Images
            'attributes.*.image.array' => __('luxury_market.attribute_image_array'),
            'attributes.*.image.*.image' => __('luxury_market.attribute_image_invalid'),
            'attributes.*.image.*.mimes' => __('luxury_market.attribute_image_format'),

            'attributes.*.price.*.numeric' => __('luxury_market.attribute_price_numeric'),
            'attributes.*.price.*.min' => __('luxury_market.attribute_price_min'),




        ];
    }

    /**
     * Handle failed validation.
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => 0,
            'message' => __('luxury_market.validation_failed'),
            'result' => ['errors' => $validator->errors()],
        ], 422));
    }
}
