<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Favorite;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    use ApiResponseTrait;
    /**
     * Display a listing of the resource.
     */


    public function index(Request $request)
    {
        $user = Auth::guard('api')->user();

        if ($request->filled('product_id')) {
            $product = Product::with([
                'category:id,name',
                'images',
                'attributes.values',
                'reviews.user:id,name,email'
            ])->select(
                'id',
                'title',
                'price',
                'rating',
                'description',
                'quantity',
                'discount',
                'category_id',
                'created_at',
                'delivery_time_min',
                'delivery_time_max',
                'delivery_time_unit',
                'views'
            )
                ->find($request->product_id);

            if (!$product) {
                return $this->errorResponse('product_not_found', 'luxury_market', 404);
            }
            $product->increment('views');
            $product->refresh();
            return $this->successResponse([
                'product' => [
                    'id' => $product->id,
                    'title' => $product->title,
                    'original_price' => $product->price,
                    'price_after_discount' => $product->price_after_discount,
                    'discount' => $product->discount,
                    'discount_amount' => $product->discount_amount,
                    'quantity' => $product->quantity,
                    'description' => $product->description,
                    'rating' => $product->rating,
                    'delivery_time_min' => $product->delivery_time_min,
                    'delivery_time_max' => $product->delivery_time_max,
                    'delivery_time_unit' => $product->delivery_time_unit,
                    'views'        => $product->views,
                    'review_count' => $product->review_count,
                    'images' => $product->images->pluck('image_path', 'id'),
                    'category' => $product->category,
                    'created_at' => $product->created_at,
                    'is_favorite' => $user ? Favorite::where('user_id', $user->id)
                        ->where('favoritable_id', $product->id)
                        ->where('favoritable_type', Product::class)
                        ->exists() : null,
                    'attributes' => $product->attributes->map(function ($attr) {
                        return [
                            'id' => $attr->id,
                            'name_en' => $attr->name_en,
                            'name_nl' => $attr->name_nl,
                            'values' => $attr->values->map(function ($value) {
                                return [
                                    'id' => $value->id,
                                    'text' => $value->text_value,
                                    'nl_text' => $value->nl_text_value,
                                    'image' => $value->image_path ? asset('storage/' . $value->image_path) : null,
                                    'price' => $value->price,

                                ];
                            }),
                        ];
                    }),
                    'reviews' => $product->reviews->map(function ($review) {
                        return [
                            'id' => $review->id,
                            'user' => $review->user,
                            'rating' => $review->rating,
                            'comment' => $review->comment,
                            'created_at' => $review->created_at,
                        ];
                    }),
                ]
            ], 'luxury_market', 'product_retrieved_successfully');
        }

        $query = Product::query();

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('price_min') && $request->filled('price_max')) {
            $query->whereBetween('price', [$request->price_min, $request->price_max]);
        } elseif ($request->filled('price_min')) {
            $query->where('price', '>=', $request->price_min);
        } elseif ($request->filled('price_max')) {
            $query->where('price', '<=', $request->price_max);
        }

        if ($request->filled('date_added')) {
            $query->whereDate('created_at', $request->date_added);
        }

        if ($request->filled('new_products') && $request->new_products) {
            $query->where('created_at', '>=', now()->subDays(3))
                ->orderBy('created_at', 'desc');
        }
        if ($request->filled('has_discount') && $request->has_discount == 1) {
            $query->where('discount', '>', 0);
        }
        $products = $query->with([
            'category:id,name',
            'images',
            'attributes.values',
            'reviews.user:id,name,email'
        ])
            ->select(
                'id',
                'title',
                'price',
                'quantity',
                'discount',
                'description',
                'category_id',
                'rating',
                'review_count',
                'created_at',
                'delivery_time_min',
                'delivery_time_max',
                'delivery_time_unit',
                'views'
            );
        $order = $request->get('order', 'desc');
        $products = $products->orderBy('created_at', $order);

        if ($request->filled('paginate') && $request->paginate) {
            $products = $products->paginate($request->get('per_page', 10));
        } else {
            $products = $products->get();
        }


        return $this->successResponse([
            'products' => $products->map(function ($product) use ($user) {

                return [
                    'id' => $product->id,
                    'title' => $product->title,
                    'original_price' => $product->price,
                    'price_after_discount' => $product->price_after_discount,
                    'discount' => $product->discount,
                    'discount_amount' => $product->discount_amount,
                    'quantity' => $product->quantity,
                    'rating' => $product->rating,
                    'delivery_time_min' => $product->delivery_time_min,
                    'delivery_time_max' => $product->delivery_time_max,
                    'delivery_time_unit' => $product->delivery_time_unit,
                    'description' => $product->description,
                    'views'        => $product->views,
                    'review_count' => $product->review_count,
                    'images' => $product->images->pluck('image_path', 'id'),
                    'category' => $product->category,
                    'is_favorite' => $user ? Favorite::where('user_id', $user->id)
                        ->where('favoritable_id', $product->id)
                        ->where('favoritable_type', Product::class)
                        ->exists() : null,
                    'attributes' => $product->attributes->map(function ($attr) {
                        return [
                            'id' => $attr->id,
                            'name_en' => $attr->name_en,
                            'name_nl' => $attr->name_nl,
                            'values' => $attr->values->map(function ($value) {
                                return [
                                    'id' => $value->id,
                                    'text' => $value->text_value,
                                    'nl_text' => $value->nl_text_value,
                                    'image' => $value->image_path ? asset('storage/' . $value->image_path) : null,
                                    'price' => $value->price,
                                ];
                            }),
                        ];
                    }),
                    'reviews' => $product->reviews->map(function ($review) {
                        return [
                            'id' => $review->id,
                            'user' => $review->user,
                            'rating' => $review->rating,
                            'comment' => $review->comment,
                            'created_at' => $review->created_at,
                        ];
                    }),
                    'created_at' => $product->created_at,
                ];
            })
        ], 'luxury_market', 'products_retrieved_successfully');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('luxurymarket::create');
    }

    public function store(ProductRequest $request)
    {

        $productData = $request->validated();
        DB::beginTransaction();
        try {
            $product = Product::create($productData);
            $priceAfterDiscount = $productData['price_after_dicount'] ?? null;


            $discountAmount = 0;
            $discountPercentage = 0.00;
            $originalPrice = $product->price;
            if ($originalPrice > 0 && $priceAfterDiscount > 0 && $priceAfterDiscount < $originalPrice) {

                $discountAmount = $originalPrice - $priceAfterDiscount;
                $discountPercentage = round(($discountAmount / $originalPrice) * 100, 2);
            }
            $product->discount = $discountPercentage;
            $product->save();
            if (!empty($productData['attributes'])) {
                foreach ($productData['attributes'] as $attr) {
                    $productAttribute = ProductAttribute::create([
                        'product_id' => $product->id,
                        'name_en' => $attr['name_en'] ?? null,
                        'name_nl' => $attr['name_nl'] ?? null,
                    ]);

                    if (!empty($attr['value']) || !empty($attr['image'])) {
                        $textValues = $attr['value'] ?? [];
                        $nlValues = $attr['nl_value'] ?? [];
                        $images = $attr['image'] ?? [];
                        $prices = $attr['price'] ?? [];

                        $maxCount = max(count($textValues), count($nlValues), count($images));
                        $textValues = array_pad($textValues, $maxCount, null);
                        $nlValues = array_pad($nlValues, $maxCount, null);
                        $images = array_pad($images, $maxCount, null);
                        $prices = array_pad($prices, $maxCount, null);

                        foreach (range(0, $maxCount - 1) as $index) {
                            $textValue = $textValues[$index];
                            $nlTextValue = $nlValues[$index];
                            $imageFile = $images[$index];
                            $priceValue = is_numeric($prices[$index]) ? $prices[$index] : null;

                            $imagePath = null;
                            if ($imageFile instanceof \Illuminate\Http\UploadedFile) {
                                $imagePath = $imageFile->store('attributes', 'public');
                            }

                            ProductAttributeValue::create([
                                'product_attribute_id' => $productAttribute->id,
                                'text_value' => $textValue,
                                'nl_text_value' => $nlTextValue,
                                'image_path' => $imagePath,
                                'price' => $priceValue,
                            ]);
                        }
                    }
                }
            }
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $imagePath = $image->store('products', 'public');
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $imagePath,
                    ]);
                }
            }
            DB::commit();

            return $this->successResponse(['product' => $product], 'luxury_market', 'product_created_successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse(
                'transaction_failed',
                'luxury_market',
                500,
                ['errors' => $e->getMessage()]
            );
        }
    }



    /**
     * Show the specified resource.
     */
    public function show($id)
    {
        return view('luxurymarket::show');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        return view('luxurymarket::edit');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, $id)
    {
        DB::beginTransaction();

        try {
            $product = Product::findOrFail($id);
            $productData = $request->validated();

            $originalPrice = $productData['original_price'] ?? $product->original_price;
            $priceAfterDiscount = $productData['price_after_discount'] ?? $product->price_after_discount;


            $discountAmount = 0;
            $discountPercentage = 0.00;

            if ($originalPrice > 0 && $priceAfterDiscount > 0 && $priceAfterDiscount < $originalPrice) {
                $discountAmount = $originalPrice - $priceAfterDiscount;
                $discountPercentage = round(($discountAmount / $originalPrice) * 100, 2);
            }

            $product->update(array_filter([
                'title' => $productData['title'] ?? $product->title,
                'delivery_time_min' => $productData['delivery_time_min'] ?? $product->delivery_time_min,
                'delivery_time_max' => $productData['delivery_time_max'] ?? $product->delivery_time_max,
                'delivery_time_unit' => $productData['delivery_time_unit'] ?? $product->delivery_time_unit,
                'price' => $originalPrice,
                'discount' => $discountPercentage,
                'quantity' => $productData['quantity'] ?? $product->quantity,
                'description' => $productData['description'] ?? $product->description,
                'category_id' => $productData['category_id'] ?? $product->category_id,
            ], fn($value) => !is_null($value)));

            if (!empty($productData['deleted_images'])) {
                $imagesToDelete = ProductImage::whereIn('id', $productData['deleted_images'])
                    ->where('product_id', $product->id)
                    ->get();

                foreach ($imagesToDelete as $image) {
                    Storage::disk('public')->delete($image->image_path);
                    $image->delete();
                }
            }


            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $imagePath = $image->store('products', 'public');
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $imagePath,
                    ]);
                }
            }

            if (!empty($productData['deleted_attributes'])) {
                ProductAttribute::whereIn('id', $productData['deleted_attributes'])
                    ->where('product_id', $product->id)
                    ->delete();
            }

            if (!empty($productData['deleted_values'])) {
                ProductAttributeValue::whereIn('id', $productData['deleted_values'])
                    ->delete();
            }

            if (!empty($productData['attributes'])) {
                foreach ($productData['attributes'] as $attr) {
                    $attribute = ProductAttribute::find($attr['id']);
                    if ($attribute) {
                        $attribute->update(array_filter([
                            'name_en' => array_key_exists('name_en', $attr) ? $attr['name_en'] : $attribute->name_en,
                            'name_nl' => array_key_exists('name_nl', $attr) ? $attr['name_nl'] : $attribute->name_nl,
                        ], fn($value) => !is_null($value)));
                    }


                    if (!empty($attr['values'])) {
                        foreach ($attr['values'] as $valueData) {
                            $attributeValue = ProductAttributeValue::find($valueData['id']);
                            if ($attributeValue) {
                                $attributeValue->update(array_filter([
                                    'text_value' => array_key_exists('text', $valueData) ? $valueData['text'] : $attributeValue->text_value,
                                    'nl_text_value' => array_key_exists('nl_text', $valueData) ? $valueData['nl_text'] : $attributeValue->nl_text_value,
                                    'price' => array_key_exists('price', $valueData) ? $valueData['price'] : $attributeValue->price,
                                ], fn($value) => !is_null($value)));


                                if (array_key_exists('image', $valueData)) {
                                    if ($valueData['image'] === null) {

                                        if (!empty($attributeValue->image_path)) {
                                            Storage::disk('public')->delete($attributeValue->image_path);
                                        }
                                        $attributeValue->update(['image_path' => null]);
                                    } elseif ($valueData['image'] instanceof \Illuminate\Http\UploadedFile) {

                                        if (!empty($attributeValue->image_path)) {
                                            Storage::disk('public')->delete($attributeValue->image_path);
                                        }
                                        $imagePath = $valueData['image']->store('attributes', 'public');
                                        $attributeValue->update(['image_path' => $imagePath]);
                                    }
                                }
                            }
                        }
                    }
                }
            }
            if (!empty($productData['new_values'])) {
                foreach ($productData['new_values'] as $newValue) {
                    if (!empty($newValue['attribute_id'])) {
                        $attribute = ProductAttribute::find($newValue['attribute_id']);
                        if ($attribute) {
                            error_log($newValue['text']);
                            error_log($newValue['nl_text']);

                            $textValue = $newValue['text'] ?? null;
                            $nlTextValue = $newValue['nl_text'] ?? null;
                            error_log($nlTextValue);
                            $priceValue = is_numeric($newValue['price']) ? $newValue['price'] : null;
                            $imagePath = null;

                            if (!empty($newValue['image']) && $newValue['image'] instanceof \Illuminate\Http\UploadedFile) {
                                $imagePath = $newValue['image']->store('attributes', 'public');
                            }

                            ProductAttributeValue::create([
                                'product_attribute_id' => $attribute->id,
                                'text_value' => $textValue,
                                'nl_text_value' => $nlTextValue,
                                'image_path' => $imagePath,
                                'price' => $priceValue,
                            ]);
                        }
                    }
                }
            }
            if (!empty($productData['new_attributes'])) {
                foreach ($productData['new_attributes'] as $attr) {
                    $productAttribute = ProductAttribute::create([
                        'product_id' => $product->id,
                        'name_en' => $attr['name_en'] ?? null,
                        'name_nl' => $attr['name_nl'] ?? null,
                    ]);

                    if (!empty($attr['value']) || !empty($attr['image'])) {
                        $textValues = $attr['value'] ?? [];
                        $nlTextValues = $attr['nl_value'] ?? [];


                        $images = $attr['image'] ?? [];
                        $prices = $attr['price'] ?? [];

                        $maxCount = max(count($textValues), count($images));
                        $textValues = array_pad($textValues, $maxCount, null);
                        $nlTextValues = array_pad($nlTextValues, $maxCount, null);
                        $images = array_pad($images, $maxCount, null);
                        $prices = array_pad($prices, $maxCount, null);

                        foreach (range(0, $maxCount - 1) as $index) {
                            $textValue = $textValues[$index];
                            $nlTextValue = $nlTextValues[$index];

                            $imageFile = $images[$index];
                            $priceValue = is_numeric($prices[$index]) ? $prices[$index] : null;

                            $imagePath = null;
                            if ($imageFile instanceof \Illuminate\Http\UploadedFile) {
                                $imagePath = $imageFile->store('attributes', 'public');
                            }

                            ProductAttributeValue::create([
                                'product_attribute_id' => $productAttribute->id,
                                'text_value' => $textValue,
                                'nl_text_value' => $nlTextValue,
                                'image_path' => $imagePath,
                                'price' => $priceValue,
                            ]);
                        }
                    }
                }
            }
            DB::commit();

            return $this->successResponse(['product' => $product], 'luxury_market', 'product_updated_successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse(
                'transaction_failed',
                'luxury_market',
                500,
                ['errors' => $e->getMessage()]
            );
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            $product = Product::findOrFail($id);

            $product->delete();

            ProductImage::where('product_id', $product->id)->delete();
            ProductAttributeValue::whereIn('product_attribute_id', ProductAttribute::where('product_id', $product->id)->pluck('id'))->delete();
            ProductAttribute::where('product_id', $product->id)->delete();

            DB::commit();

            return $this->successResponse([], 'luxury_market', 'product_soft_deleted_successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse(
                'transaction_failed',
                'luxury_market',
                500,
                ['errors' => $e->getMessage()]
            );
        }
    }

    // public function addDiscount(Request $request, $productId)
    // {
    //     $validated = $request->validate([
    //         'discount' => 'required|numeric|min:0|max:100',
    //     ]);

    //     $product = Product::find($productId);

    //     if (!$product) {
    //         return $this->errorResponse('product_not_found', 'luxury_market', 404);
    //     }

    //     $product->update(['discount' => $validated['discount']]);

    //     return $this->successResponse(['product' => $product], 'luxury_market', 'discount_added_successfully');
    // }

    // public function removeDiscount($productId)
    // {
    //     $product = Product::find($productId);

    //     if (!$product) {
    //         return $this->errorResponse('product_not_found', 'luxury_market', 404);
    //     }

    //     $product->update(['discount' => 0]);

    //     return $this->successResponse(['product' => $product], 'luxury_market', 'discount_removed_successfully');
    // }
}
