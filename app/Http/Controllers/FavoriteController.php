<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\Favorite;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class FavoriteController extends Controller
{
    use ApiResponseTrait;
    public function toggleFavorite(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:product,category',
            'id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                'validation_failed',
                'luxury_market',
                422,
                ['errors' => $validator->errors()]
            );
        }


        $user = Auth::guard('api')->user();
        $model = $request->type === 'product' ? Product::class : Category::class;

        try {
            $item = $model::findOrFail($request->id);
        } catch (ModelNotFoundException $e) {

            return $this->errorResponse(
                'item_not_found',
                'luxury_market',
                404,
                ['id' => __('luxury_market.no_item_with_this_id')]
            );
        }

        $existingFavorite = Favorite::where('user_id', $user->id)
            ->where('favoritable_id', $item->id)
            ->where('favoritable_type', $model)
            ->first();

        if ($existingFavorite) {
            $existingFavorite->delete();
            return $this->successResponse([], 'luxury_market', 'favorite_removed');
        } else {
            $Favorite = Favorite::create([
                'user_id' => $user->id,
                'favoritable_id' => $item->id,
                'favoritable_type' => $model,
            ]);
            return $this->successResponse(['favorite' => $Favorite], 'luxury_market', 'favorite_added');
        }
    }


    public function getFavorites()
    {
        $user = Auth::guard('api')->user();
        $favoriteProducts = Product::whereHas('favorites', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with('category:id,name', 'images')->select('id', 'title', 'price', 'category_id', 'created_at')->get();

        $favoriteCategories = Category::whereHas('favorites', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->select('id', 'name', 'image_path')->get();

        return $this->successResponse([
            'favorite_products' => $favoriteProducts,
            'favorite_categories' => $favoriteCategories
        ], 'luxury_market', 'favorites_retrieved_successfully');
    }
}