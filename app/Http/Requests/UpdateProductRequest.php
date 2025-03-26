<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateProductRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $productId = $this->route('id');
        $product = Product::find($productId);
        return [
            'category_id' => 'nullable|exists:categories,id',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'original_price' => 'nullable|numeric|min:0',
            'price_after_discount' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'quantity' => 'nullable|integer|min:1',
            'delivery_time_min' => 'nullable|integer|min:0',
            'delivery_time_max' => ['nullable', 'integer', function ($attribute, $value, $fail) use ($product) {
                $min = $this->input('delivery_time_min');

                if ($min === null) {

                    if ($product) {
                        $min = $product->delivery_time_min;
                    }
                }

                if ($min !== null && $value !== null && $value < $min) {
                    $fail(__('luxury_market.delivery_time_max_must_be_gte'));
                }
            }],
            'delivery_time_unit' => 'nullable|string|in:days,months,weeks',

            // Product Images (Optional)
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp',

            // Arrays for Deleted Items
            'deleted_images' => 'nullable|array',
            'deleted_images.*' => 'nullable|integer|exists:product_images,id',

            'deleted_attributes' => 'nullable|array',
            'deleted_attributes.*' => 'integer|exists:product_attributes,id',

            'deleted_values' => 'nullable|array',
            'deleted_values.*' => 'integer|exists:product_attribute_values,id',

            // Attributes (Optional)
            'attributes' => 'nullable|array',
            'attributes.*.id' => 'nullable|integer|exists:product_attributes,id',
            'attributes.*.name_en' => 'sometimes|nullable|string|max:255',
            'attributes.*.name_nl' => 'sometimes|nullable|string|max:255',

            // Attribute Values (Optional)
            'attributes.*.values' => 'nullable|array',
            'attributes.*.values.*.id' => 'nullable|integer|exists:product_attribute_values,id',
            'attributes.*.values.*.text' => 'sometimes|nullable|string|max:255',
            'attributes.*.values.*.nl_text' => 'sometimes|nullable|string|max:255',

            'attributes.*.values.*.price' => 'sometimes|nullable|numeric|min:0',

            // Attribute Images (Optional)
            // 'attributes.*.values.*.image' => 'sometimes|file|image|mimes:jpeg,png,jpg,gif,webp|max:2048',

            'attributes.*.values.*.image' => [
                'sometimes',
                function ($attribute, $value, $fail) {
                    if (!is_null($value) && !$value instanceof \Illuminate\Http\UploadedFile && $value !== 'null') {
                        $fail(__('luxury_market.attribute_image_invalid'));
                    }
                },
                'nullable',
                'file',
                'image',
                'mimes:jpeg,png,jpg,gif,webp',

            ],

            ////
            'new_values' => 'nullable|array',
            'new_values.*.attribute_id' => 'required|integer|exists:product_attributes,id',
            'new_values.*.text' => 'nullable|string|max:255',
            'new_values.*.nl_text' => 'nullable|string|max:255',

            'new_values.*.price' => 'nullable|numeric|min:0',
            'new_values.*.image' => 'nullable|file|image|mimes:jpeg,png,jpg,gif,webp',

            //New  Attributes (Optional)
            'new_attributes' => 'nullable|array',
            'new_attributes.*.name_en' => 'nullable|string|max:255',
            'new_attributes.*.name_nl' => 'nullable|string|max:255',

            // Attribute Text Values (Required if present)
            'new_attributes.*.value' => 'sometimes|array|min:1',
            'new_attributes.*.value.*' => 'string|max:255',

            'new_attributes.*.nl_value' => 'sometimes|array|min:1',
            'new_attributes.*.nl_value.*' => 'string|max:255',

            // Attribute Images (Optional & Multiple)
            'new_attributes.*.image' => 'sometimes|array',
            'new_attributes.*.image.*' => 'image|mimes:jpeg,png,jpg,gif,webp',

            'new_attributes.*.price' => 'sometimes|array',
            'new_attributes.*.price.*' => 'nullable|numeric|min:0',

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
            'category_id.exists' => __('luxury_market.category_id_invalid'),
            'title.max' => __('luxury_market.title_max'),
            'original_price.numeric' => __('luxury_market.price_numeric'),
            'original_price.min' => __('luxury_market.price_min'),
            'price_after_discount.numeric' => __('luxury_market.price_numeric'),
            'price_after_discount.min' => __('luxury_market.price_min'),
            'discount.numeric' => __('luxury_market.discount_numeric'),
            'discount.min' => __('luxury_market.discount_min'),
            'discount.max' => __('luxury_market.discount_max'),
            'discount_amount.numeric' => __('luxury_market.discount_amount_numeric'),
            'discount_amount.min' => __('luxury_market.discount_amount_min'),
            'quantity.integer' => __('luxury_market.quantity_integer'),
            'quantity.min' => __('luxury_market.quantity_min'),
            'delivery_time_min.integer' => __('luxury_market.delivery_time_min_integer'),
            'delivery_time_min.min' => __('luxury_market.delivery_time_min_min'),
            'delivery_time_max.integer' => __('luxury_market.delivery_time_max_integer'),
            'delivery_time_max.gte' => __('luxury_market.delivery_time_max_gte'),
            'delivery_time_unit.in' => __('luxury_market.delivery_time_unit_in'),

            // Product Images
            'images.array' => __('luxury_market.images_array'),
            'images.*.image' => __('luxury_market.image_invalid'),
            'images.*.mimes' => __('luxury_market.image_format'),
            'images.*.max' => __('luxury_market.image_max_size'),

            // Deleted Items
            'deleted_images.array' => __('luxury_market.deleted_images_array'),
            'deleted_images.*.integer' => __('luxury_market.deleted_images_integer'),
            'deleted_images.*.exists' => __('luxury_market.deleted_images_exists'),

            'deleted_attributes.array' => __('luxury_market.deleted_attributes_array'),
            'deleted_attributes.*.integer' => __('luxury_market.deleted_attributes_integer'),
            'deleted_attributes.*.exists' => __('luxury_market.deleted_attributes_exists'),

            'deleted_values.array' => __('luxury_market.deleted_values_array'),
            'deleted_values.*.integer' => __('luxury_market.deleted_values_integer'),
            'deleted_values.*.exists' => __('luxury_market.deleted_values_exists'),

            // Attributes
            'attributes.array' => __('luxury_market.attributes_array'),
            'attributes.*.id.integer' => __('luxury_market.attribute_id_integer'),
            'attributes.*.id.exists' => __('luxury_market.attribute_id_exists'),
            'attributes.*.name_en.string' => __('luxury_market.attribute_name_string'),
            'attributes.*.name_en.max' => __('luxury_market.attribute_name_max'),
            'attributes.*.name_nl.string' => __('luxury_market.attribute_name_string'),
            'attributes.*.name_nl.max' => __('luxury_market.attribute_name_max'),

            // Attribute Values
            'attributes.*.values.array' => __('luxury_market.attribute_value_array'),
            'attributes.*.values.*.id.integer' => __('luxury_market.attribute_value_id_integer'),
            'attributes.*.values.*.id.exists' => __('luxury_market.attribute_value_id_exists'),
            'attributes.*.values.*.text.string' => __('luxury_market.attribute_value_string'),
            'attributes.*.values.*.text.max' => __('luxury_market.attribute_value_max'),
            'attributes.*.values.*.price.numeric' => __('luxury_market.attribute_price_numeric'),
            'attributes.*.values.*.price.min' => __('luxury_market.attribute_price_min'),

            // Attribute Images
            'attributes.*.values.*.image.image' => __('luxury_market.attribute_image_invalid'),
            'attributes.*.values.*.image.mimes' => __('luxury_market.attribute_image_format'),
            'attributes.*.values.*.image.max' => __('luxury_market.attribute_image_max_size'),



            'new_attributes.array' => __('luxury_market.attributes_array'),
            'new_attributes.*.name_en.string' => __('luxury_market.attribute_name_string'),
            'new_attributes.*.name_en.max' => __('luxury_market.attribute_name_max'),
            'new_attributes.*.name_nl.string' => __('luxury_market.attribute_name_string'),
            'new_attributes.*.name_nl.max' => __('luxury_market.attribute_name_max'),


            'new_attributes.*.value.array' => __('luxury_market.attribute_value_array'),
            'new_attributes.*.value.min' => __('luxury_market.attribute_value_min'),
            'new_attributes.*.value.*.string' => __('luxury_market.attribute_value_string'),
            'new_attributes.*.value.*.max' => __('luxury_market.attribute_value_max'),


            'new_attributes.*.nl_value.array' => __('luxury_market.attribute_value_array'),
            'new_attributes.*.nl_value.min' => __('luxury_market.attribute_value_min'),
            'new_attributes.*.nl_value.*.string' => __('luxury_market.attribute_value_string'),
            'new_attributes.*.nl_value.*.max' => __('luxury_market.attribute_value_max'),

            // Attribute Images
            'new_attributes.*.image.array' => __('luxury_market.attribute_image_array'),
            'new_attributes.*.image.*.image' => __('luxury_market.attribute_image_invalid'),
            'new_attributes.*.image.*.mimes' => __('luxury_market.attribute_image_format'),
            'new_attributes.*.image.*.max' => __('luxury_market.attribute_image_max_size'),

            'new_attributes.*.price.*.numeric' => __('luxury_market.attribute_price_numeric'),
            'new_attributes.*.price.*.min' => __('luxury_market.attribute_price_min'),


            'new_values.array' => __('luxury_market.new_values_array'),
            'new_values.*.attribute_id.exists' => __('luxury_market.new_values_attribute_id_exists'),
            'new_values.*.text.max' => __('luxury_market.new_values_text_max'),
            'new_values.*.price.numeric' => __('luxury_market.new_values_price_numeric'),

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
