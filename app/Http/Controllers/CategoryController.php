<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;
use App\Traits\ApiResponseTrait;


class CategoryController extends Controller
{
    use ApiResponseTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $categories = Category::with('products:id,category_id,title,price,quantity,created_at', 'products.images')
            ->select('id', 'name', 'image_path');

        if ($request->filled('paginate') && $request->paginate) {
            $categories = $categories->paginate($request->get('per_page', 10));
        } else {
            $categories = $categories->get();
        }

        return $this->successResponse(['categories' => $categories], 'luxury_market', 'categories_retrieved_successfully');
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
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //
    }
}