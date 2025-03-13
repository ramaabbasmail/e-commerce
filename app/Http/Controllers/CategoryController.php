<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;
use App\Traits\ApiResponseTrait;
use Illuminate\Support\Facades\Auth;
use App\Models\Favorite;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    use ApiResponseTrait;
    /**
     * Display a listing of the resource.
     */

    public function index(Request $request)
    {
        $user = Auth::guard('api')->user();

        $categories = Category::with('products:id,category_id,title,price,quantity,created_at', 'products.images')
            ->select('id', 'name', 'image_path');

        if ($request->filled('paginate') && $request->paginate) {
            $categories = $categories->paginate($request->get('per_page', 10));
        } else {
            $categories = $categories->get();
        }

        return $this->successResponse([
            'categories' => $categories->map(function ($category) use ($user) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'image_path' => $category->image_path,
                    'is_favorite' => $user ? Favorite::where('user_id', $user->id)
                        ->where('favoritable_id', $category->id)
                        ->where('favoritable_type', Category::class)
                        ->exists() : null,
                    'products' => $category->products->map(function ($product) use ($user) {
                        return [
                            'id' => $product->id,
                            'title' => $product->title,
                            'price' => $product->price,
                            'quantity' => $product->quantity,
                            'created_at' => $product->created_at,
                            'is_favorite' => $user ? Favorite::where('user_id', $user->id)
                                ->where('favoritable_id', $product->id)
                                ->where('favoritable_type', Product::class)
                                ->exists() : null,
                            'images' => $product->images->pluck('image_path'),
                        ];
                    }),
                ];
            })
        ], 'luxury_market', 'categories_retrieved_successfully');
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('luxurymarket::create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CategoryRequest $request)
    {

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('luxury_market/categories', 'public')
            : null;
        $category = Category::create([
            'name' => $request->input('name'),
            'image_path' => $imagePath,
        ]);

        return $this->successResponse(['category' => $category], 'luxury_market', 'category_created_successfully');
    }
    /**
     * Show the specified resource.
     */
    public function show($id)
    {
        return view('luxurymarket::show');
    }
    public function update(UpdateCategoryRequest $request, Category $category)
    {
        DB::beginTransaction();

        try {
            if ($request->hasFile('image')) {
                if ($category->image_path) {
                    Storage::disk('public')->delete($category->image_path);
                }

                $imagePath = $request->file('image')->store('luxury_market/categories', 'public');
                $category->image_path = $imagePath;
            }

            $category->update([
                'name' => $request->input('name'),
            ]);

            DB::commit();

            return $this->successResponse(['category' => $category], 'luxury_market', 'category_updated_successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('luxury_market', 'category_update_failed', 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        return view('luxurymarket::edit');
    }


    /**
     * Remove the specified resource from storage.
     */


    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            $category = Category::findOrFail($id);

            if ($category->image_path) {
                Storage::disk('public')->delete($category->image_path);
            }

            $category->delete();

            DB::commit();

            return $this->successResponse([], 'luxury_market', 'category_deleted_successfully');
        } catch (\Exception $e) {
            DB::rollBack();

            return $this->errorResponse('luxury_market', 'category_delete_failed', 500);
        }
    }
}
